<?php

namespace Tests\Feature;

use App\Models\Cabang;
use App\Models\Presensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Support\MembuatData;
use Tests\TestCase;

class PresensiTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private const DI_KANTOR = '-3.388050,114.635020';

    private const DI_LUAR = '-3.390500,114.635000'; // ± 278 m

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(config('presensi.foto.disk'));
        $this->siapkanMaster();
    }

    private function kirim(string $lokasi, float $akurasi = 10.0)
    {
        return $this->postJson(route('presensi.store'), ['lokasi' => $lokasi, 'akurasi' => $akurasi, 'foto' => $this->fotoDataUrl()]);
    }

    public function test_presensi_masuk_dalam_radius_berhasil_dan_tercatat_terlambat(): void
    {
        Carbon::setTestNow('2026-11-16 09:12:00'); // Senin
        $k = $this->buatKaryawan();

        $this->actingAs($k, 'karyawan');
        $this->kirim(self::DI_KANTOR)->assertOk()->assertJson(['ok' => true, 'jenis' => 'masuk', 'terlambat_menit' => 12]);

        $p = Presensi::query()->where('nik', '1001')->firstOrFail();
        $this->assertSame('09:12:00', $p->jam_in);
        $this->assertNotNull($p->foto_in);
        Storage::disk(config('presensi.foto.disk'))->assertExists($p->foto_in);
    }

    public function test_presensi_di_luar_radius_ditolak(): void
    {
        Carbon::setTestNow('2026-11-16 08:55:00');
        $this->actingAs($this->buatKaryawan(), 'karyawan');

        $this->kirim(self::DI_LUAR)->assertStatus(422)->assertJson(['ok' => false, 'kode' => 'radius']);
        $this->assertDatabaseCount('presensi', 0);
    }

    public function test_hr_mengatur_cabang_tambahan_untuk_presensi_foto(): void
    {
        Carbon::setTestNow('2026-11-19 08:55:00');
        $karyawan = $this->buatKaryawan();
        $lokasiGambut = '-3.400000,114.600000';
        Cabang::query()->create([
            'kode_cabang' => 'GBT', 'nama_cabang' => 'Kantor Kas Gambut',
            'lokasi_cabang' => $lokasiGambut, 'radius_cabang' => 100,
        ]);
        $data = ['nama_lengkap' => $karyawan->nama_lengkap, 'kode_cabang' => 'PST', 'aktif' => 1];

        $hr = $this->buatAdmin(User::ROLE_HR);
        $this->actingAs($hr, 'user');
        $this->put(route('panel.karyawan.update', $karyawan), $data + ['cabang_tambahan' => ['', 'GBT']])
            ->assertRedirect(route('panel.karyawan.index'));
        $this->assertDatabaseHas('cabang_tambahan_karyawan', ['nik' => $karyawan->nik, 'kode_cabang' => 'GBT']);

        $this->actingAs($karyawan, 'karyawan');
        $this->get(route('presensi.create'))->assertOk()->assertSee('Pusat, Kantor Kas Gambut');
        $this->kirim($lokasiGambut)->assertOk()->assertJson(['jenis' => 'masuk']);

        $this->actingAs($hr, 'user');
        $this->put(route('panel.karyawan.update', $karyawan), $data + ['cabang_tambahan' => ['']])
            ->assertRedirect(route('panel.karyawan.index'));
        $this->assertDatabaseCount('cabang_tambahan_karyawan', 0);
    }

    public function test_akurasi_gps_buruk_ditolak(): void
    {
        Carbon::setTestNow('2026-11-16 08:55:00');
        $this->actingAs($this->buatKaryawan(), 'karyawan');

        $this->kirim(self::DI_KANTOR, 450)->assertStatus(422)->assertJson(['kode' => 'akurasi']);
    }

    public function test_tidak_bisa_presensi_di_hari_minggu(): void
    {
        Carbon::setTestNow('2026-11-15 09:00:00'); // Minggu
        $this->actingAs($this->buatKaryawan(), 'karyawan');

        $this->kirim(self::DI_KANTOR)->assertStatus(422)->assertJson(['kode' => 'jadwal']);
    }

    public function test_alur_masuk_lalu_pulang_dan_tidak_bisa_ganda(): void
    {
        $this->actingAs($this->buatKaryawan(), 'karyawan');

        Carbon::setTestNow('2026-11-16 08:50:00');
        $this->kirim(self::DI_KANTOR)->assertOk()->assertJson(['jenis' => 'masuk', 'terlambat_menit' => 0]);

        Carbon::setTestNow('2026-11-16 12:00:00'); // sebelum jam pulang: wajib alasan, belum tercatat
        $this->kirim(self::DI_KANTOR)->assertStatus(422)->assertJson(['kode' => 'pulang_cepat']);

        Carbon::setTestNow('2026-11-16 17:05:00');
        $this->kirim(self::DI_KANTOR)->assertOk()->assertJson(['jenis' => 'pulang']);

        $this->kirim(self::DI_KANTOR)->assertStatus(422)->assertJson(['kode' => 'selesai']);
        $this->assertSame('17:05:00', Presensi::query()->first()->jam_out);
    }

    public function test_foto_bukan_gambar_ditolak(): void
    {
        Carbon::setTestNow('2026-11-16 08:55:00');
        $this->actingAs($this->buatKaryawan(), 'karyawan');

        $this->postJson(route('presensi.store'), ['lokasi' => self::DI_KANTOR, 'akurasi' => 10, 'foto' => 'data:text/html;base64,PGgxPmhhY2s8L2gxPg=='])
            ->assertStatus(422)->assertJson(['kode' => 'foto']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }
}
