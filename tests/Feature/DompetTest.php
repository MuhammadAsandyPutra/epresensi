<?php

namespace Tests\Feature;

use App\Models\Cabang;
use App\Models\Departemen;
use App\Models\HariLibur;
use App\Models\Karyawan;
use App\Models\LiburSabtu;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\PresensiTahan;
use App\Models\RotasiSabtu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\MembuatData;
use Tests\TestCase;

class DompetTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private Karyawan $orang;

    private User $admin;

    private User $hr;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-23 15:00'));
        $this->siapkanMaster();
        $this->orang = $this->buatKaryawan('00001');
        $this->admin = $this->buatAdmin();
        $this->hr = $this->buatAdmin(User::ROLE_HR);
    }

    private function hadir(string $tanggal, string $jam): Presensi
    {
        return Presensi::create(['nik' => '00001', 'tanggal_presensi' => $tanggal, 'jam_in' => $jam, 'kode_jam_kerja' => 'JK01']);
    }

    public function test_toleransi_dan_koreksi_memperbarui_tunjangan_karyawan_dan_panel(): void
    {
        $this->hadir('2026-12-01', '09:05:00');
        $p = $this->hadir('2026-12-02', '09:05:01');
        $s = $this->actingAs($this->orang, 'karyawan')->get('/dompet')->assertOk()->assertSee('Rp70.000')->viewData('saldo');
        $this->assertSame([2, 1, 1, 30000, 40000, 70000], [$s['jumlah'], $s['penuh'], $s['telat'], $s['makan'], $s['transport'], $s['total']]);
        $hari = collect($s['harian'])->keyBy(fn ($row) => $row['tanggal']->day);
        $this->assertSame(50000, $hari[1]['total']);
        $this->assertSame([0, 20000, 20000], [$hari[2]['makan'], $hari[2]['transport'], $hari[2]['total']]);
        $this->assertSame($s['total'], $hari->sum('total'));
        $this->actingAs($this->admin, 'user')->get('/panel/dompet/00001')->assertOk()->assertSee('Rp70.000');
        $p->update(['jam_in' => '08:59:00']);
        $this->get('/panel/dompet')->assertOk()->assertSee('Rp100.000');
    }

    public function test_tanpa_presensi_izin_sakit_cuti_dan_libur_semua_nol(): void
    {
        foreach ([1, 2, 3] as $jenis) {
            PengajuanIzin::create(['nik' => '00001', 'tgl_izin' => '2026-12-0'.$jenis, 'status' => $jenis, 'status_approved' => 1, 'jumlah_hari' => 1, 'keterangan' => 'Uji']);
        }
        HariLibur::create(['tanggal' => '2026-12-04', 'keterangan' => 'Libur umum']);
        $s = $this->actingAs($this->orang, 'karyawan')->get('/dompet')->assertOk()->viewData('saldo');
        $this->assertSame([0, 0, 0, 0], [$s['jumlah'], $s['makan'], $s['transport'], $s['total']]);
        $hari = collect($s['harian'])->keyBy(fn ($row) => $row['tanggal']->day);
        $this->assertCount(23, $hari);
        foreach ([1 => 'Izin', 2 => 'Sakit', 3 => 'Cuti', 7 => 'Tanpa keterangan'] as $i => $nama) {
            $this->assertSame([$nama, 0], [$hari[$i]['status'], $hari[$i]['total']]);
        }
        $this->assertSame(0, $hari[4]['total']);
        $this->assertSame(0, $hari[6]['total']);
        $this->assertSame(0, $hari[23]['total']);
        $this->get('/dompet?bulan=2027-01')->assertSessionHasErrors('bulan');
    }

    public function test_rotasi_dan_libur_sabtu_perorangan(): void
    {
        RotasiSabtu::query()->insert(['mulai' => '2026-12-19', 'kelompok_awal' => 'A', 'kode_jam_kerja' => 'JK01', 'anggota' => json_encode(['00001' => 'A'])]);
        $this->hadir('2026-12-19', '08:30:00');
        $this->actingAs($this->hr, 'user')->get('/panel/dompet')->assertSee('Rp50.000');
        LiburSabtu::create(['nik' => '00001', 'tanggal' => '2026-12-19', 'alasan' => 'Libur pengganti', 'aktif' => true, 'dibuat_oleh' => $this->hr->id]);
        $this->assertSame(0, $this->get('/panel/dompet')->viewData('total')['total']);
    }

    public function test_karyawan_hanya_melihat_saldo_pribadi_dan_riwayat(): void
    {
        $this->hadir('2026-12-01', '09:15:00')->update(['lembur_menit' => 90, 'lembur_status' => 1, 'keterangan_lembur' => 'Keterangan privat']);
        $lain = $this->buatKaryawan('00002');
        $this->actingAs($lain, 'karyawan')->get('/dompet?nik=00001')->assertSee('0 hari hadir')->assertDontSee('1 hari hadir');
        $this->get('/panel/dompet')->assertRedirect();
        $this->get('/panel/dompet/rekap/excel?bulan=2026-11')->assertRedirect();
        $this->actingAs($this->orang, 'karyawan')->get('/dompet')->assertOk()->assertSee('1 hari hadir')->assertSee('1 hari terlambat di kantor')
            ->assertDontSee('Keterangan privat')->assertDontSee('Simulasi')->assertDontSee('pencairan')->assertSee('Beta');
        $this->actingAs($this->buatAdmin(User::ROLE_DIREKSI), 'user')->get('/panel/dompet')->assertForbidden();
    }

    public function test_tidak_ada_endpoint_pencairan_dan_tidak_memerlukan_tabel_transaksi(): void
    {
        $this->actingAs($this->hr, 'user');
        foreach (['00001/ajukan', 'formulir/1/batal', 'formulir/1/bayar'] as $old) {
            $this->post('/panel/dompet/'.$old)->assertNotFound();
        }
        $this->get('/panel/dompet/formulir/1')->assertNotFound();
        $this->get('/panel/dompet')->assertDontSee('pencairan')->assertOk();
        $this->get('/panel/dompet/00001')->assertDontSee('Buat formulir')->assertOk();
    }

    public function test_agregat_dan_filter_cabang_departemen_karyawan(): void
    {
        Cabang::create(['kode_cabang' => 'KCM', 'nama_cabang' => 'Unit Cabang', 'lokasi_cabang' => '-3,114', 'radius_cabang' => 100]);
        Departemen::create(['kode_dept' => 'TI', 'nama_dept' => 'Teknologi']);
        $this->buatKaryawan('00002', ['kode_cabang' => 'KCM']);
        $this->buatKaryawan('00003', ['kode_dept' => 'TI']);
        $this->buatKaryawan('00004', ['aktif' => false]);
        $this->hadir('2026-12-01', '09:12:00');
        foreach (['00002', '00003', '00004'] as $nik) {
            Presensi::create(['nik' => $nik, 'tanggal_presensi' => '2026-12-01', 'jam_in' => '08:30:00', 'kode_jam_kerja' => 'JK01']);
        }
        $this->actingAs($this->hr, 'user');
        foreach (['cabang', 'departemen', 'karyawan'] as $g) {
            $s = $this->get('/panel/dompet?grup='.$g)->assertOk()->viewData('total');
            $this->assertSame([3, 3, 1, 60000, 60000, 120000], [$s['pegawai'], $s['jumlah'], $s['telat'], $s['makan'], $s['transport'], $s['total']]);
        }
        $this->get('/panel/dompet?grup=cabang')->assertSee('Unit Cabang')->assertSee('Rp70.000');
        $this->get('/panel/dompet?grup=departemen')->assertSee('Teknologi')->assertSee('Rp70.000');
        $this->get('/panel/dompet?cabang=PST&departemen=OPS')->assertSee('Rp20.000')->assertDontSee('Karyawan 00003');
        $this->get('/panel/dompet?cari=00002')->assertSee('Karyawan 00002')->assertDontSee('Karyawan 00001');
        $this->get('/panel/dompet?status=nonaktif')->assertSee('Karyawan 00004')->assertDontSee('Karyawan 00003');
        $this->get('/panel/dompet?grup=lain')->assertSessionHasErrors('grup');
    }

    public function test_dokumen_akuntansi_hanya_hr_mulai_akhir_bulan_wita(): void
    {
        $this->actingAs($this->admin, 'user');
        foreach (['excel', 'cetak'] as $format) {
            $this->get('/panel/dompet/rekap/'.$format.'?bulan=2026-11')->assertForbidden();
        }
        $this->actingAs($this->hr, 'user');
        $this->travelTo(Carbon::parse('2026-12-30 23:59:59'));
        $this->get('/panel/dompet')->assertDontSee('Unduh Excel')->assertSee('Rekap sementara');
        foreach (['excel', 'cetak'] as $format) {
            $this->get('/panel/dompet/rekap/'.$format.'?bulan=2026-12&siap=1')->assertForbidden();
        }
        $this->travelTo(Carbon::parse('2026-12-31 00:00:00'));
        $this->get('/panel/dompet')->assertSee('Unduh Excel');
        $this->get('/panel/dompet/rekap/cetak')->assertOk()->assertSee('Rp30.000')->assertSee('Akuntansi');
        $this->get('/panel/dompet/rekap/cetak?bulan=2026-11')->assertOk()->assertSee('November 2026');
        $this->get('/panel/dompet/rekap/cetak?bulan=2027-01')->assertSessionHasErrors('bulan');
    }

    public function test_excel_angka_nik_teks_dan_tidak_ada_rumus_dari_nama(): void
    {
        $this->orang->update(['nama_lengkap' => '=2+3 & Uji']);
        $this->buatKaryawan('00002');
        $this->hadir('2026-11-04', '09:10:00');
        $this->hadir('2026-11-05', '08:10:00');
        $this->actingAs($this->hr, 'user');
        $res = $this->get('/panel/dompet/rekap/excel?bulan=2026-11&grup=departemen&cari=00001')
            ->assertOk()->assertDownload('rekap-tunjangan-2026-11-departemen.xlsx');
        $this->assertStringStartsWith('PK', $res->getContent());
        $path = sys_get_temp_dir().'/uji-'.bin2hex(random_bytes(10)).'.zip';
        file_put_contents($path, $res->getContent());
        try {
            $zip = new \PharData($path);
            foreach ([1, 2] as $n) {
                $xml = $zip["xl/worksheets/sheet$n.xml"]->getContent();
                $this->assertStringContainsString('<v>70000</v>', $xml);
                $this->assertStringNotContainsString('Karyawan 00002', $xml);
                $this->assertStringNotContainsString('<f>', $xml);
            }
            $this->assertStringContainsString('>00001</t>', $xml);
            $this->assertStringContainsString('=2+3 &amp; Uji', $xml);
        } finally {
            unset($zip);
            unlink($path);
        }
        $this->get('/panel/dompet/rekap/cetak?bulan=2026-11&nik=00001')->assertSee('70.000')->assertSee('Terlambat · hanya transport')->assertDontSee('Karyawan 00002');
    }

    public function test_total_dan_laporan_tidak_terbatas_halaman_pertama(): void
    {
        for ($i = 2; $i <= 26; $i++) {
            $this->buatKaryawan(sprintf('%05d', $i));
        }
        $this->actingAs($this->hr, 'user');
        Presensi::create(['nik' => '00026', 'tanggal_presensi' => '2026-11-04', 'jam_in' => '08:30:00', 'kode_jam_kerja' => 'JK01']);
        $url = '/panel/dompet?bulan=2026-11';
        $s = $this->get($url)->assertOk()->assertDontSee('Karyawan 00026')->viewData('total');
        $this->assertSame(26, $s['pegawai']);
        $this->get($url.'&page=2')->assertSee('Karyawan 00026')->assertSee('Rp50.000');
        $this->get('/panel/dompet/rekap/cetak?bulan=2026-11&page=1')->assertSee('Karyawan 00026')->assertSee('50.000');
    }

    public function test_saldo_bertambah_setelah_masuk_tanpa_menunggu_pulang_dan_tidak_berganda(): void
    {
        $this->actingAs($this->orang, 'karyawan');
        $this->assertSame(0, $this->get('/dompet')->viewData('saldo')['total']);
        $p = $this->hadir('2026-12-23', '08:59:00');
        $this->assertSame(50000, $this->get('/dompet')->viewData('saldo')['total']);
        $p->update(['jam_out' => '17:00:00']);
        $this->assertSame(50000, $this->get('/dompet')->viewData('saldo')['total']);
        $p->update(['jam_in' => null]);
        $this->assertSame(0, $this->get('/dompet')->viewData('saldo')['total']);
    }

    public function test_tugas_luar_tetap_memerlukan_presensi_masuk_dan_mendapat_dua_tunjangan(): void
    {
        PengajuanIzin::create(['nik' => '00001', 'tgl_izin' => '2026-12-01', 'tgl_selesai' => '2026-12-03', 'status' => 4, 'status_approved' => 1, 'jumlah_hari' => 3, 'keterangan' => 'Tugas', 'lokasi_tugas' => 'Lokasi uji']);
        $this->hadir('2026-12-01', '08:45:00');
        $this->hadir('2026-12-02', '09:45:00');
        $s = $this->actingAs($this->orang, 'karyawan')->get('/dompet')->assertOk()->viewData('saldo');
        $hari = collect($s['harian'])->keyBy(fn ($r) => $r['tanggal']->day);
        $this->assertSame([50000, 50000, 0], [$hari[1]['total'], $hari[2]['total'], $hari[3]['total']]);
        $this->assertSame([2, 0, 60000, 40000, 100000], [$s['jumlah'], $s['telat'], $s['makan'], $s['transport'], $s['total']]);
        $this->actingAs($this->hr, 'user')->get('/panel/dompet')->assertSee('Rp100.000');
    }

    public function test_presensi_tertahan_kosong_tetapi_pulang_tertahan_tidak_menghapus_hak_masuk(): void
    {
        PresensiTahan::create(['nik' => '00001', 'tanggal_presensi' => '2026-12-01', 'jam_in' => '08:30:00', 'kode_jam_kerja' => 'JK01', 'alasan' => 'Di luar radius']);
        $this->hadir('2026-12-02', '08:30:00');
        PresensiTahan::create(['nik' => '00001', 'tanggal_presensi' => '2026-12-02', 'jam_out' => '17:00:00', 'kode_jam_kerja' => 'JK01', 'alasan' => 'Di luar radius']);
        $s = $this->actingAs($this->orang, 'karyawan')->get('/dompet')->assertOk()->assertSee('Menunggu persetujuan presensi')->viewData('saldo');
        $this->assertSame(50000, $s['total']);
    }

    public function test_izin_disetujui_dan_libur_mengalahkan_presensi_yang_bertumpuk(): void
    {
        foreach ([1, 2, 3, 5, 6, 7] as $i => $jenis) {
            $tgl = ['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-07', '2026-12-08'][$i];
            PengajuanIzin::create(['nik' => '00001', 'tgl_izin' => $tgl, 'status' => $jenis, 'status_approved' => 1, 'jumlah_hari' => 1, 'keterangan' => 'Uji']);
            $this->hadir($tgl, '09:20:00');
        }
        HariLibur::create(['tanggal' => '2026-12-09', 'keterangan' => 'Libur']);
        $this->hadir('2026-12-09', '08:00:00');
        $this->hadir('2026-12-06', '08:00:00');
        $s = $this->actingAs($this->hr, 'user')->get('/panel/dompet/00001')->assertOk()->viewData('saldo');
        $this->assertSame([0, 0, 0], [$s['jumlah'], $s['telat'], $s['total']]);
    }
}
