<?php

namespace Tests\Feature;

use App\Enums\JenisPengajuan;
use App\Enums\StatusHarian;
use App\Enums\StatusPengajuan;
use App\Models\PengajuanIzin;
use App\Services\PengajuanService;
use App\Services\RekapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\MembuatData;
use Tests\TestCase;

class CutiMenikahTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-01'));
        $this->siapkanMaster();
    }

    public function test_menikah_dihitung_per_hari_kerja_tanpa_memotong_saldo(): void
    {
        $k = $this->buatKaryawan();
        $this->actingAs($k, 'karyawan')->get(route('izin.create'))->assertOk()->assertSee('Cuti Menikah');
        // Jumat sampai Selasa, tanpa jadwal akhir pekan.
        $data = ['jenis' => '7', 'tgl_izin' => '2026-11-06', 'tgl_selesai' => '2026-11-10'];
        $this->postJson(route('izin.pratinjau'), $data)->assertOk()
            ->assertJsonPath('data.hari', 3)->assertJsonPath('data.potong_cuti', false)
            ->assertJsonPath('data.sisa_setelah', 12)->assertJsonPath('data.pinjam', 0);
        $this->post(route('izin.store'), $data)->assertRedirect(route('izin.index'));
        $p = PengajuanIzin::sole();
        $this->assertSame(JenisPengajuan::Menikah, $p->jenis());
        $this->assertSame(StatusPengajuan::Menunggu, $p->status_approved);
        $this->get(route('izin.index', ['jenis' => 7]))->assertOk()->assertSee('Tidak mengurangi saldo cuti tahunan.');
        $this->postJson(route('izin.pratinjau'), $data)->assertStatus(422)->assertJsonFragment(['message' => 'Sudah ada pengajuan lain pada tanggal tersebut.']);
        $d = $this->buatAdmin('direksi');
        $this->actingAs($d, 'user')->get(route('panel.pengajuan.index', ['jenis' => 7]))
            ->assertOk()->assertSee('Tanpa potongan cuti tahunan');
        $service = app(PengajuanService::class);
        $service->putuskan($p, StatusPengajuan::Disetujui, $d);
        $this->assertSame(12, $service->sisaCuti($k, 2026));
        $rekap = app(RekapService::class);
        $hari = Carbon::parse('2026-11-09');
        $ctx = $rekap->muat(collect([$k]), $hari, $hari);
        $this->assertSame(StatusHarian::Cuti, $rekap->baris($k, $ctx, $hari, $hari)->first()['status']);
    }

    public function test_batas_berlaku_pada_pratinjau_dan_penyimpanan(): void
    {
        $this->actingAs($this->buatKaryawan(), 'karyawan');
        $data = ['jenis' => 7, 'tgl_izin' => '2026-11-02', 'tgl_selesai' => '2026-11-05'];
        $this->postJson(route('izin.pratinjau'), $data)->assertStatus(422)->assertSee('maksimal 3 hari kerja');
        $this->post(route('izin.store'), $data)->assertSessionHas('galat');
        $this->assertDatabaseCount('pengajuan_izin', 0);
        config(['presensi.izin.menikah_maks_hari' => 4]);
        $this->postJson(route('izin.pratinjau'), $data)->assertOk()->assertJsonPath('data.hari', 4);
    }
}
