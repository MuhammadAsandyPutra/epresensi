<?php

namespace Tests\Feature;

use App\Models\Cabang;
use App\Models\HariLibur;
use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\MembuatData;
use Tests\TestCase;

class KehadiranRekanTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private Karyawan $saya;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-23 10:00')); // Rabu
        $this->siapkanMaster();
        $this->saya = $this->buatKaryawan('00001');
    }

    private function hadir(string $nik, string $jam = '08:30:00'): void
    {
        Presensi::create(['nik' => $nik, 'tanggal_presensi' => '2026-12-23', 'jam_in' => $jam, 'kode_jam_kerja' => 'JK01']);
    }

    private function ajukan(string $nik, int $jenis): void
    {
        PengajuanIzin::create(['nik' => $nik, 'tgl_izin' => '2026-12-23', 'status' => $jenis, 'status_approved' => 1, 'jumlah_hari' => 1, 'keterangan' => 'Rahasia pribadi', 'lokasi_tugas' => 'Lokasi rahasia']);
    }

    public function test_mengelompokkan_rekan_satu_cabang_aktif(): void
    {
        Cabang::create(['kode_cabang' => 'KCM', 'nama_cabang' => 'Cabang Lain', 'lokasi_cabang' => '-3,114', 'radius_cabang' => 100]);
        $this->buatKaryawan('00002');
        $this->buatKaryawan('00003');
        $this->buatKaryawan('00004', ['kode_cabang' => 'KCM']);
        $this->buatKaryawan('00005', ['aktif' => false]);
        $this->hadir('00002', '09:47:00');
        $this->hadir('00004');
        $res = $this->actingAs($this->saya, 'karyawan')->get('/kehadiran')->assertOk()
            ->assertSee('Karyawan 00002')->assertSee('Karyawan 00003')
            ->assertDontSee('Karyawan 00004')->assertDontSee('Karyawan 00005')
            ->assertDontSee('09:47')->assertDontSee('erlambat')->assertDontSee('00002-');
        $this->assertSame(['sudah' => 1, 'belum' => 2, 'bebas' => 0], $res->viewData('jumlah'));
        $this->assertSame('sudah', $res->viewData('orang')->firstWhere('nama', 'Karyawan 00002')['kelompok']);
        $this->hadir('00001');
        $this->assertSame(2, $this->get('/kehadiran')->viewData('jumlah')['sudah']);
    }

    public function test_alasan_tidak_masuk_dan_lokasi_tugas_tidak_dibuka(): void
    {
        foreach (['00002' => 1, '00003' => 2, '00004' => 3, '00005' => 4] as $nik => $jenis) {
            $this->buatKaryawan($nik);
            $this->ajukan($nik, $jenis);
        }
        $res = $this->actingAs($this->saya, 'karyawan')->get('/kehadiran')->assertOk()
            ->assertSee('Tidak bertugas')->assertSee('Tugas luar')
            ->assertDontSee('Rahasia pribadi')->assertDontSee('Lokasi rahasia')->assertDontSee('Sakit')->assertDontSee('Cuti');
        $this->assertSame(['sudah' => 0, 'belum' => 2, 'bebas' => 3], $res->viewData('jumlah'));
    }

    public function test_hari_libur_akhir_pekan_dan_akses(): void
    {
        $this->get('/kehadiran')->assertRedirect();
        $this->actingAs($this->saya, 'karyawan');
        $this->get('/dashboard')->assertSee(route('kehadiran'));
        $this->travelTo(Carbon::parse('2026-12-27 09:00')); // Minggu
        $this->get('/kehadiran')->assertOk()->assertSee('Tidak ada jadwal kerja hari ini')->assertDontSee('Belum hadir');
        HariLibur::create(['tanggal' => '2026-12-25', 'keterangan' => 'Hari Natal']);
        $this->travelTo(Carbon::parse('2026-12-25 09:00'));
        $this->get('/kehadiran')->assertOk()->assertSee('Libur: Hari Natal');
    }
}
