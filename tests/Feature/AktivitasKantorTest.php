<?php

namespace Tests\Feature;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Models\HariLibur;
use App\Models\PengajuanIzin;
use App\Models\Pengaturan;
use App\Models\RotasiSabtu;
use App\Services\QrPresensiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Support\MembuatData;
use Tests\TestCase;

class AktivitasKantorTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private const LOKASI = ['lokasi' => '-3.388050,114.635020', 'akurasi' => 10];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-22 08:15'));
        Storage::fake(config('presensi.foto.disk'));
        $this->siapkanMaster();
        $this->actingAs($this->buatKaryawan('1001', ['boleh_presensi_luar' => true]), 'karyawan');
    }

    private function cek(string $gerak, bool $libur = false): void
    {
        $this->get(route('dashboard'))->assertOk()
            ->assertSee('data-aktivitas="'.$gerak.'"', false)
            ->assertSee('data-libur="'.(int) $libur.'"', false)
            ->assertSeeInOrder(['aktivitas-kantor.js', 'kantor-3d.js']);
    }

    public function test_gps_masuk_dan_pulang_masing_masing_sekali_dan_json_tidak_menghabiskan_animasi(): void
    {
        $this->get(route('dashboard'))->assertOk()
            ->assertSee('data-awal="07:30" data-akhir="10:00" data-pulang="17:00"', false);
        $this->cek('datang');
        $gps = route('presensi.gps');
        $data = self::LOKASI + ['tanggal' => '2026-12-22'];
        $this->postJson($gps, $data + ['jenis' => 'pulang'])->assertUnprocessable();
        $this->cek('datang');
        $this->postJson($gps, $data + ['jenis' => 'masuk'])->assertOk();
        $this->getJson(route('dashboard', ['konten' => 'pencapaian']))->assertOk();
        $this->cek('masuk');
        $this->cek('diam');
        $this->travelTo(Carbon::parse('2026-12-22 17:00'));
        $this->postJson($gps, $data + ['jenis' => 'pulang'])->assertOk();
        $this->cek('pulang');
        $this->cek('diam');
    }

    public function test_foto_berhasil_dan_foto_pulang_yang_ditahan(): void
    {
        $url = route('presensi.store');
        $this->postJson($url, self::LOKASI + ['foto' => $this->fotoDataUrl()])->assertOk();
        $this->cek('masuk');
        $this->travelTo(Carbon::parse('2026-12-22 17:00'));
        $this->postJson($url, [
            'lokasi' => '-3.390500,114.635000', 'akurasi' => 10, 'foto' => $this->fotoDataUrl(),
            'alasan_luar_kantor' => 'Selesai melakukan kunjungan nasabah',
        ])->assertOk()->assertJsonPath('ditahan', true);
        $this->cek('diam');
    }

    public function test_qr_berhasil_memicu_animasi_masuk(): void
    {
        Pengaturan::simpan('qr.aktif', 1);
        Pengaturan::simpan('qr.mode', 'berganti');
        $token = app(QrPresensiService::class)->buat('PST')['token'];
        $this->postJson(route('presensi.qr.store'), self::LOKASI + ['token' => $token])->assertOk();
        $this->cek('masuk');
        $this->cek('diam');
    }

    public function test_penanda_kedaluwarsa_tidak_memutar_adegan_lama(): void
    {
        $this->postJson(route('presensi.gps'), self::LOKASI + [
            'tanggal' => '2026-12-22', 'jenis' => 'masuk',
        ])->assertOk();
        $this->travel(3)->minutes();
        $this->cek('diam');
    }

    public function test_giliran_sabtu_dan_hari_libur(): void
    {
        RotasiSabtu::query()->insert([
            'mulai' => '2026-12-26', 'kelompok_awal' => 'A',
            'kode_jam_kerja' => 'JK01', 'anggota' => json_encode(['1001' => 'A']),
        ]);
        $this->travelTo(Carbon::parse('2026-12-26 08:30'));
        $this->cek('datang');
        HariLibur::query()->create(['tanggal' => '2026-12-26', 'keterangan' => 'Libur uji']);
        $this->cek('diam', true);
        $this->travelTo(Carbon::parse('2027-01-02 08:30'));
        $this->cek('diam', true);
    }

    public function test_cuti_disetujui_tidak_memperlihatkan_karyawan_datang(): void
    {
        PengajuanIzin::query()->create([
            'nik' => '1001', 'tgl_izin' => '2026-12-22', 'tgl_selesai' => '2026-12-22',
            'status' => JenisPengajuan::Cuti, 'status_approved' => StatusPengajuan::Disetujui,
            'potong_cuti' => true, 'jumlah_hari' => 1, 'keterangan' => 'Cuti uji',
        ]);
        $this->cek('diam');
    }
}
