<?php

namespace Tests\Feature;

use App\Enums\StatusHarian;
use App\Enums\StatusPengajuan;
use App\Exceptions\AturanBisnisException;
use App\Services\PengajuanService;
use App\Services\RekapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Support\MembuatData;
use Tests\TestCase;

class CutiMelahirkanTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-01'));
        $this->siapkanMaster();
    }

    public function test_riwayat_saldo_dan_presensi(): void
    {
        $k = $this->buatKaryawan('1001', ['jatah_cuti' => 12]);
        $s = app(PengajuanService::class);
        $this->actingAs($k, 'karyawan')->get('/presensi/izin/buat')->assertOk()->assertSee('Cuti Melahirkan');
        $data = ['jenis' => 5, 'tgl_izin' => '2026-12-18', 'tgl_selesai' => '2026-12-19'];
        $this->postJson('/presensi/izin/pratinjau', $data)->assertOk()->assertJsonPath('data.selesai', '2027-03-17')->assertJsonPath('data.hari_kalender', 90);
        $p = $s->ajukan($k, $data);
        $this->assertFalse($p->potong_cuti);
        $this->assertLessThan(90, $p->jumlah_hari);
        $this->get('/presensi/izin?jenis=5')->assertOk()->assertSee('90 hari kalender');
        $d = $this->buatAdmin('direksi');
        $this->actingAs($d, 'user')->get(route('panel.pengajuan.index', ['jenis' => 5]))->assertOk()->assertSee('90 hari kalender');
        $s->putuskan($p, StatusPengajuan::Disetujui, $d);
        foreach ([2026, 2027] as $year) {
            $this->assertSame(12, $s->sisaCuti($k, $year));
        }
        $r = app(RekapService::class);
        $day = Carbon::parse('2026-12-21');
        $ctx = $r->muat(collect([$k]), $day, $day);
        $this->assertSame(StatusHarian::Cuti, $r->baris($k, $ctx, $day, $day)->first()['status']);
        $this->expectException(AturanBisnisException::class);
        $s->ajukan($k, ['jenis' => 3, 'tgl_izin' => '2027-01-04']);
    }

    public function test_akhir_bulan_dan_perpanjangan(): void
    {
        Storage::fake(config('presensi.foto.disk'));
        $k = $this->buatKaryawan();
        $s = app(PengajuanService::class);
        $d = $this->buatAdmin('direksi');
        $p = $s->ajukan($k, ['jenis' => 5, 'tgl_izin' => '2026-11-30']);
        $this->assertSame('2027-02-28', $p->tanggalAkhir()->toDateString());
        $data = ['jenis' => 6, 'tgl_izin' => '2027-03-01', 'tgl_selesai' => '2027-05-29'];
        $file = UploadedFile::fake()->create('surat.pdf', 10, 'application/pdf');
        $this->actingAs($k, 'karyawan')->postJson('/presensi/izin/pratinjau', $data + ['lampiran' => $file])->assertStatus(422);
        $s->putuskan($p, StatusPengajuan::Disetujui, $d);
        $this->postJson('/presensi/izin/pratinjau', $data)->assertStatus(422);
        $this->postJson('/presensi/izin/pratinjau', ['tgl_selesai' => '2027-05-30', 'lampiran' => $file] + $data)->assertStatus(422);
        $ext = $s->ajukan($k, $data, $file);
        $s->putuskan($ext, StatusPengajuan::Disetujui, $d);
        $this->assertFalse($ext->potong_cuti);
        $this->assertSame(0,$ext->hari_pinjam);
    }
}
