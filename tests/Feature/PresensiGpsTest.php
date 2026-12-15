<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use App\Services\QrPresensiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Support\MembuatData;
use Tests\TestCase;

class PresensiGpsTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private const DI_KANTOR = '-3.388050,114.635020';

    private const DI_LUAR = '-3.390500,114.635000'; // ± 278 m dari kantor (radius 100 m)

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(config('presensi.foto.disk'));
        // 08:30:00 tepat di awal slot 60 detik (epoch lokal berkelipatan menit), sehingga batas slot mudah diuji.
        Carbon::setTestNow('2026-11-16 08:30:00'); // Senin
        $this->siapkanMaster();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Pengaturan::lupakan(); // cache pengaturan bersifat statis: jangan bocor ke test lain
        parent::tearDown();
    }

    private function kirim(array $data = [])
    {
        return $this->postJson(route('presensi.gps'), $data + [
            'jenis' => 'masuk', 'tanggal' => '2026-11-16', 'lokasi' => self::DI_KANTOR, 'akurasi' => 10,
        ]);
    }

    public function test_absen_gps_tanpa_foto_dan_tidak_berubah_karena_ketukan_ganda(): void
    {
        Pengaturan::simpan('qr.aktif', 1);
        $this->actingAs($this->buatKaryawan('1001'), 'karyawan');
        $this->get(route('dashboard'))->assertOk()->assertSee('Absen Masuk');
        $this->kirim()->assertOk()->assertJson(['jenis' => 'masuk']);
        $this->kirim()->assertStatus(422)->assertJson(['kode' => 'sesi']);
        $this->get(route('dashboard'))->assertOk()->assertSee('Absen Pulang');
        $this->kirim(['jenis' => 'pulang'])->assertStatus(422)->assertJson(['kode' => 'pulang_cepat']);
        Carbon::setTestNow('2026-11-16 17:00:00');
        $this->kirim(['jenis' => 'pulang'])->assertOk()->assertJson(['jenis' => 'pulang']);
        $this->kirim(['jenis' => 'pulang'])->assertStatus(422);
        $this->assertDatabaseHas('presensi', ['metode' => 'gps', 'foto_in' => null, 'foto_out' => null]);
        $this->get(route('dashboard'))->assertDontSee('id="absen-gps"', false);
    }

    public function test_radius_tetap_wajib_bagi_karyawan_lapangan_dan_akurasi_diperiksa(): void
    {
        $this->actingAs($this->buatKaryawan('1001', ['boleh_presensi_luar' => true]), 'karyawan');
        $this->kirim(['lokasi' => self::DI_LUAR])->assertStatus(422)->assertJson(['kode' => 'radius']);
        $this->kirim(['akurasi' => null])->assertStatus(422);
        $this->kirim(['akurasi' => 99999])->assertStatus(422)->assertJson(['kode' => 'akurasi']);
        $this->kirim(['tanggal' => '2026-11-15'])->assertStatus(422);
        $this->assertDatabaseCount('presensi', 0);
        $this->assertDatabaseCount('presensi_tahan', 0);
    }

    public function test_gps_lalu_qr(): void
    {
        Pengaturan::simpan('qr.aktif', 1);
        $this->actingAs($this->buatKaryawan('1001'), 'karyawan');
        $this->kirim()->assertOk();
        Carbon::setTestNow('2026-11-16 17:00:00');
        $this->postJson(route('presensi.qr.store'), [
            'token' => app(QrPresensiService::class)->buat('PST')['token'],
            'lokasi' => self::DI_KANTOR, 'akurasi' => 10,
        ])->assertOk();
        $this->assertDatabaseHas('presensi', ['metode' => 'gps-qr']);
    }
}
