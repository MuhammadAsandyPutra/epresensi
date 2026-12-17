<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Services\PengajuanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Support\MembuatData;
use Tests\TestCase;

class KoreksiPengingatTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-16 16:50'));
        $this->siapkanMaster();
    }

    public function test_koreksi(): void
    {
        $k = $this->buatKaryawan();
        $s = app(PengajuanService::class);
        $p = $s->ajukan($k, ['jenis' => 3, 'tgl_izin' => '2026-11-17']);
        $s->putuskan($p, StatusPengajuan::Disetujui, $this->buatAdmin('direksi'));
        $url = route('panel.pengajuan.tanggal', $p);
        $data = ['asal' => '2026-11-17 / 2026-11-17 / 1', 'tgl_izin' => '2026-11-17', 'tgl_selesai' => '2026-11-18', 'alasan' => 'Salah tanggal'];
        $this->actingAs($this->buatAdmin('hr'), 'user')->patch($url, $data)->assertForbidden();
        $this->actingAs($this->buatAdmin(), 'user')->get(route('panel.pengajuan.index'))->assertSee('Koreksi tanggal');
        $this->patch($url, $data)->assertSessionHas('sukses');
        $this->assertSame(2, $p->refresh()->jumlah_hari);
        $this->assertSame(StatusPengajuan::Menunggu, $p->status_approved);
        $this->assertSame(10, $s->sisaCuti($k, 2026));
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'cuti.koreksi']);
        $this->patch($url, $data)->assertSessionHas('galat');
    }

    public function test_bentrok_dan_saldo_tidak_dihitung_ganda(): void
    {
        $k = $this->buatKaryawan('1001', ['jatah_cuti' => 1]);
        $s = app(PengajuanService::class);
        $p = $s->ajukan($k, ['jenis' => 3, 'tgl_izin' => '2026-11-17']);
        $s->ajukan($k, ['jenis' => 3, 'tgl_izin' => '2026-11-19']);
        $url = route('panel.pengajuan.tanggal', $p);
        $data = ['asal' => '2026-11-17 / 2026-11-17 / 0', 'tgl_izin' => '2026-11-18', 'tgl_selesai' => '2026-11-19', 'alasan' => 'Salah tanggal'];
        $this->actingAs($this->buatAdmin(), 'user')->patch($url, $data)->assertSessionHas('galat');
        $this->assertSame('2026-11-17', $p->refresh()->tgl_izin->toDateString());
        $data['tgl_selesai'] = '2026-11-18';
        $this->patch($url, $data)->assertSessionHas('sukses');
        $this->assertSame('2026-11-18', $p->refresh()->tgl_izin->toDateString());
    }

    public function test_pengingat(): void
    {
        $k = $this->buatKaryawan();
        $data = ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc', 'keys' => ['auth' => str_repeat('A', 22), 'p256dh' => str_repeat('A', 87)]];
        $this->actingAs($k, 'karyawan')->postJson('/pengingat-pulang', $data)->assertNoContent();
        $cmd = 'presensi:ingatkan-pulang --dry-run';
        $this->artisan($cmd)->expectsOutput('Kandidat 0, gagal 0')->assertSuccessful();
        DB::table('presensi')->insert(['nik' => $k->nik, 'tanggal_presensi' => '2026-11-16', 'jam_in' => '09:00']);
        $this->artisan($cmd)->expectsOutput('Kandidat 1, gagal 0')->assertSuccessful();
        $this->travel(15)->minutes();
        $this->artisan($cmd)->expectsOutput('Kandidat 1, gagal 0')->assertSuccessful();
        DB::table('presensi')->update(['jam_out' => '17:04']);
        $this->artisan($cmd)->expectsOutput('Kandidat 0, gagal 0')->assertSuccessful();
        $this->deleteJson('/pengingat-pulang', $data)->assertNoContent();
        $this->assertDatabaseCount('pengingat_pulang', 0);
    }
}
