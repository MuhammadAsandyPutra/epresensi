<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\Karyawan;
use App\Services\PengajuanService;
use App\Services\PushKaryawan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Support\MembuatData;
use Tests\TestCase;

class PushKaryawanTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-16 15:59:00'));
        $this->siapkanMaster();
        config(['pengingat' => ['subject' => 'a', 'publicKey' => 'b', 'privateKey' => 'c']]);
        foreach (['1001', '1002', '1003'] as $nik) {
            $this->buatKaryawan($nik, ['aktif' => $nik !== '1003']);
            DB::table('pengingat_pulang')->insert(['nik' => $nik, 'perangkat' => hash('sha256', $nik), 'langganan' => 'test']);
        }
    }

    public function test_mengaji_sekali_dan_coba_ulang_jika_gagal(): void
    {
        $mock = $this->partialMock(PushKaryawan::class);
        $mock->shouldReceive('kirim')->times(3)->withArgs(fn ($row, $body, $ttl) => $row->nik !== '1003' && str_contains($body, 'mengaji'))->andReturn(true, false, true);
        $cmd = 'presensi:ingatkan-pulang';
        $this->artisan($cmd)->expectsOutput('Terkirim 0, gagal 0')->assertSuccessful();
        $this->travel(1)->minutes();
        $this->artisan($cmd.' --dry-run')->expectsOutput('Kandidat 2, gagal 0')->assertSuccessful();
        $this->artisan($cmd)->expectsOutput('Terkirim 1, gagal 1')->assertFailed();
        $this->travel(1)->minutes();
        $this->artisan($cmd)->expectsOutput('Terkirim 1, gagal 0')->assertSuccessful();
        $this->artisan($cmd)->expectsOutput('Terkirim 0, gagal 0')->assertSuccessful();
        $this->travel(1)->days();
        $this->artisan($cmd.' --dry-run')->expectsOutput('Kandidat 2, gagal 0')->assertSuccessful();
        $this->travel(9)->minutes();
        $this->artisan($cmd.' --dry-run')->expectsOutput('Kandidat 0, gagal 0')->assertSuccessful();
    }

    public function test_hanya_pemohon_sesudah_commit(): void
    {
        $mock = $this->partialMock(PushKaryawan::class);
        $mock->shouldReceive('kirim')->once()->withArgs(fn ($row, $body, $ttl) => $row->nik === '1001' && str_contains($body, 'disetujui Direksi'))->andReturn(false);
        $s = app(PengajuanService::class);
        $d = $this->buatAdmin('direksi');
        $p = $s->ajukan(Karyawan::findOrFail('1001'), ['jenis' => 3, 'tgl_izin' => '2026-11-17']);
        DB::beginTransaction();
        $s->putuskan($p, StatusPengajuan::Disetujui, $d);
        DB::rollBack();
        $s->putuskan($p->refresh(), StatusPengajuan::Ditolak, $d);
        $s->kembalikanKeMenunggu($p->refresh());
        $s->putuskan($p->refresh(), StatusPengajuan::Disetujui, $d);
        $this->assertSame(StatusPengajuan::Disetujui, $p->refresh()->status_approved);
    }
}
