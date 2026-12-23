<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\LogAktivitas;
use App\Models\Presensi;
use App\Models\SkemaTunjangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\MembuatData;
use Tests\TestCase;

class SkemaTunjanganTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private Karyawan $orang;

    private User $hr;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-23 15:00'));
        $this->siapkanMaster();
        $this->orang = $this->buatKaryawan('00001');
        $this->hr = $this->buatAdmin(User::ROLE_HR);
        // 1 hari tepat waktu (50.000) dan 1 hari terlambat (20.000).
        foreach (['2026-12-01' => '08:30:00', '2026-12-02' => '09:30:00'] as $tanggal => $jam) {
            Presensi::create(['nik' => '00001', 'tanggal_presensi' => $tanggal, 'jam_in' => $jam, 'kode_jam_kerja' => 'JK01']);
        }
    }

    private function atur(string $jenis, int $nominal = 0, string $mulai = '2026-12', string $nik = '00001'): SkemaTunjangan
    {
        return SkemaTunjangan::create(['nik' => $nik, 'berlaku_mulai' => $mulai, 'jenis' => $jenis, 'nominal' => $nominal]);
    }

    private function saldo(string $bulan = '2026-12', string $nik = '00001'): array
    {
        return $this->actingAs($this->hr, 'user')->get("/panel/dompet/{$nik}?bulan={$bulan}")->assertOk()->viewData('saldo');
    }

    public function test_mobil_kantor_mendapat_uang_makan_tanpa_transport(): void
    {
        $this->atur('mobil_kantor');
        $s = $this->saldo();
        $this->assertSame([2, 1, 1, 0, 30000, 0, 0, 30000], [$s['jumlah'], $s['telat'], $s['penuh'], $s['hari_transport'], $s['makan'], $s['transport'], $s['tetap'], $s['total']]);
        $this->assertSame(30000, collect($s['harian'])->sum('total'));
        $this->actingAs($this->orang, 'karyawan')->get('/dompet')->assertOk()
            ->assertSee('fasilitas mobil kantor')->assertSee('2 hari hadir')->assertSee('Rp30.000')
            ->assertSee('Uang makan tidak dihitung.')->assertDontSee('Rp20.000');
    }

    public function test_tetap_bulanan_ditambah_uang_makan_tanpa_transport(): void
    {
        $this->atur('bulanan', 3750000);
        $s = $this->saldo();
        $this->assertSame([30000, 0, 3750000, 3780000], [$s['makan'], $s['transport'], $s['tetap'], $s['total']]);
        $this->buatKaryawan('00002');
        $this->atur('bulanan', 3750000, nik: '00002');
        $this->assertSame(3750000, $this->saldo(nik: '00002')['total']);
        $this->actingAs($this->orang, 'karyawan')->get('/dompet')->assertOk()
            ->assertSee('Rp3.780.000')->assertSee('Rp3.750.000')->assertSee('Rp30.000')->assertDontSee('Rp20.000');
    }

    public function test_tambahan_ditambahkan_sekali_per_bulan_di_atas_uang_harian(): void
    {
        $this->atur('harian', 100000);
        $s = $this->saldo();
        $this->assertSame([30000, 40000, 100000, 170000], [$s['makan'], $s['transport'], $s['tetap'], $s['total']]);
        $this->actingAs($this->orang, 'karyawan')->get('/dompet')->assertSee('Tambahan bulanan')->assertSee('Rp170.000');
    }

    public function test_perubahan_skema_tidak_mengubah_bulan_sebelumnya(): void
    {
        Presensi::create(['nik' => '00001', 'tanggal_presensi' => '2026-11-04', 'jam_in' => '08:30:00', 'kode_jam_kerja' => 'JK01']);
        $this->atur('harian', 250000, '2026-10');
        $this->atur('mobil_kantor', 0, '2026-12');
        $this->atur('bulanan', 9000000, '2027-01');
        $this->assertSame(300000, $this->saldo('2026-11')['total']);
        $this->assertSame(250000, $this->saldo('2026-10')['total']);
        $this->assertSame(0, $this->saldo('2026-09')['total']);
        $this->assertSame(30000, $this->saldo('2026-12')['total']);
        $this->travelTo(Carbon::parse('2027-01-01 08:00'));
        $this->assertSame(9000000, $this->saldo('2027-01')['total']);
    }

    public function test_nominal_bulanan_berhenti_setelah_bulan_nonaktif(): void
    {
        $this->atur('bulanan', 3750000, '2026-11');
        $this->actingAs($this->hr, 'user')->delete('/panel/karyawan/00001')->assertRedirect();
        $this->travelTo(Carbon::parse('2027-01-05 08:00'));
        $this->assertSame(3750000, $this->saldo('2026-11')['total']);
        $this->assertSame(3780000, $this->saldo('2026-12')['total']);
        $this->assertSame(0, $this->saldo('2027-01')['total']);
        $this->assertSame(0, $this->get('/panel/dompet?status=semua')->viewData('total')['total']);
        $this->orang->refresh()->update(['aktif' => true]);
        $this->assertSame(3750000, $this->saldo('2027-01')['total']);
    }

    public function test_rekap_grup_excel_dan_cetak_memakai_total_yang_sama(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 08:00'));
        $this->atur('harian', 100000);
        $this->buatKaryawan('00002');
        $this->atur('bulanan', 3750000, nik: '00002');
        $this->buatKaryawan('00003');
        $this->atur('mobil_kantor', nik: '00003');
        Presensi::create(['nik' => '00003', 'tanggal_presensi' => '2026-12-01', 'jam_in' => '08:30:00', 'kode_jam_kerja' => 'JK01']);
        $this->actingAs($this->hr, 'user');
        foreach (['karyawan', 'cabang', 'departemen'] as $grup) {
            $t = $this->get('/panel/dompet?grup='.$grup)->assertOk()->viewData('total');
            $this->assertSame([3, 2, 3, 2, 60000, 40000, 3850000, 3950000],
                [$t['pegawai'], $t['orang_tetap'], $t['jumlah'], $t['hari_transport'], $t['makan'], $t['transport'], $t['tetap'], $t['total']]);
            $this->get('/panel/dompet/rekap/cetak?grup='.$grup)->assertOk()->assertSee('3.950.000')->assertSee('3.850.000');
        }
        $this->get('/panel/dompet/rekap/cetak?nik=00001')->assertSee('Tambahan tetap per bulan')->assertSee('170.000');
        $this->get('/panel/dompet/rekap/cetak?nik=00003')->assertDontSee('Terlambat · hanya transport')->assertSee('30.000');

        $path = sys_get_temp_dir().'/uji-'.bin2hex(random_bytes(10)).'.zip';
        file_put_contents($path, $this->get('/panel/dompet/rekap/excel?nik=00001')->assertOk()->getContent());
        try {
            $zip = new \PharData($path);
            foreach ([1, 2] as $n) {
                $xml = simplexml_load_string($zip["xl/worksheets/sheet$n.xml"]->getContent());
                $baris = $xml->sheetData->row;
                $akhir = $baris[count($baris) - 1];
                $this->assertSame('170000', (string) $akhir->c[count($akhir->c) - 1]->v);
            }
            // Baris rincian harian harus berjumlah sama dengan total.
            $jumlah = 0;
            foreach ($baris as $i => $r) {
                if ((int) $r['r'] > 5 && (int) $r['r'] < (int) $akhir['r']) {
                    $jumlah += (int) $r->c[5]->v;
                }
            }
            $this->assertSame(170000, $jumlah);
        } finally {
            unset($zip);
            unlink($path);
        }
    }

    public function test_hr_menyimpan_mengganti_dan_menghapus_skema_dengan_log(): void
    {
        $this->actingAs($this->hr, 'user');
        $url = '/panel/dompet/skema/00001';
        $this->get('/panel/dompet/skema')->assertOk()->assertSee('Karyawan 00001')->assertSee('Atur');
        $this->get($url)->assertOk()->assertSee('3.750.000');
        $this->put($url, ['jenis' => 'bulanan', 'bulanan' => '3.750.000', 'berlaku_mulai' => '2026-12'])->assertSessionHasNoErrors();
        $this->put($url, ['jenis' => 'harian', 'tambahan' => '125.000', 'bulanan' => '9', 'berlaku_mulai' => '2026-12'])->assertSessionHasNoErrors();
        $this->assertSame(1, SkemaTunjangan::count());
        $this->assertSame('Uang harian + Rp125.000/bulan', SkemaTunjangan::first()->ringkas());
        $this->put($url, ['jenis' => 'mobil_kantor', 'tambahan' => '125.000', 'berlaku_mulai' => '2027-02'])->assertSessionHasNoErrors();
        $this->assertSame(0, SkemaTunjangan::where('berlaku_mulai', '2027-02')->value('nominal'));
        $this->get('/panel/dompet/skema?jenis=harian')->assertSee('Mulai Februari 2027: Fasilitas mobil kantor');
        $this->get('/panel/dompet/skema?jenis=bulanan')->assertDontSee('Karyawan 00001');
        $this->buatKaryawan('00002');
        $id = SkemaTunjangan::first()->id;
        $this->delete("/panel/dompet/skema/00002/{$id}")->assertNotFound();
        $this->delete("{$url}/{$id}")->assertRedirect();
        $this->assertSame(1, SkemaTunjangan::count());
        $this->assertSame(4, LogAktivitas::where('aksi', 'like', 'dompet.skema%')->count());
    }

    public function test_validasi_dan_hak_akses(): void
    {
        $url = '/panel/dompet/skema/00001';
        $sah = ['jenis' => 'mobil_kantor', 'berlaku_mulai' => '2026-12'];
        $this->actingAs($this->hr, 'user');
        foreach ([
            [['jenis' => 'bulanan', 'berlaku_mulai' => '2026-12'], 'bulanan'],
            [['jenis' => 'bulanan', 'bulanan' => '0', 'berlaku_mulai' => '2026-12'], 'bulanan'],
            [['jenis' => 'harian', 'tambahan' => '-5', 'berlaku_mulai' => '2026-12'], 'tambahan'],
            [['jenis' => 'harian', 'tambahan' => '1.5', 'berlaku_mulai' => '2026-12'], 'tambahan'],
            [['jenis' => 'lain', 'berlaku_mulai' => '2026-12'], 'jenis'],
            [['jenis' => 'mobil_kantor', 'berlaku_mulai' => '2024-01'], 'berlaku_mulai'],
        ] as [$isi, $kolom]) {
            $this->put($url, $isi)->assertSessionHasErrors($kolom);
        }
        $this->actingAs($this->buatAdmin(), 'user');
        $this->get('/panel/dompet/skema')->assertOk();
        $this->get($url)->assertOk()->assertSee('Hanya HR yang dapat mengubahnya')->assertDontSee('Simpan skema');
        $this->put($url, $sah)->assertForbidden();
        $this->actingAs($this->buatAdmin(User::ROLE_DIREKSI), 'user')->get('/panel/dompet/skema')->assertForbidden();
        $this->assertSame(0, SkemaTunjangan::count());
    }
}
