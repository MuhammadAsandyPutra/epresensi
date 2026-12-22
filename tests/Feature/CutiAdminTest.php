<?php

namespace Tests\Feature;

use App\Enums\StatusHarian;
use App\Enums\StatusPengajuan;
use App\Models\HariLibur;
use App\Models\Karyawan;
use App\Models\LogAktivitas;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\PresensiTahan;
use App\Services\PengajuanService;
use App\Services\RekapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Support\MembuatData;
use Tests\TestCase;

class CutiAdminTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private Karyawan $karyawan;
    private array $data = [
        'nik' => '00013', 'jenis' => '3', 'tgl_izin' => '2026-11-12',
        'tgl_selesai' => '2026-11-16', 'keterangan' => 'Karyawan lupa mengajukan di aplikasi.',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-25 10:00'));
        $this->siapkanMaster();
        $this->karyawan = $this->buatKaryawan('00013');
    }

    public function test_admin_mencatat_cuti_lampau_dan_direksi_memutuskan(): void
    {
        HariLibur::create(['tanggal' => '2026-11-13', 'keterangan' => 'Libur kantor']);
        $admin = $this->buatAdmin();
        $this->actingAs($admin, 'user')->get(route('panel.pengajuan.index'))->assertSee('Input cuti karyawan');
        $this->get(route('panel.pengajuan.cuti.create'))->assertOk()->assertSee('00013');
        $data = $this->data + ['status_approved' => 1, 'jumlah_hari' => 99, 'potong_cuti' => false];
        $this->postJson(route('panel.pengajuan.cuti.pratinjau'), $data)->assertOk()
            ->assertJsonPath('data.hari', 2)->assertJsonPath('data.sisa_setelah', 10);
        $this->assertDatabaseCount('pengajuan_izin', 0);
        $this->post(route('panel.pengajuan.cuti.store'), $data)->assertSessionHas('sukses');
        $p = PengajuanIzin::sole();
        $this->assertSame('00013', $p->nik);
        $this->assertSame(StatusPengajuan::Menunggu, $p->status_approved);
        $this->assertSame(2, $p->jumlah_hari);
        $this->assertTrue($p->potong_cuti);
        $this->assertNull($p->diputuskan_oleh);
        $log = LogAktivitas::where('aksi', 'cuti.input')->sole();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertStringContainsString('#'.$p->id.' · 00013', $log->deskripsi);
        $this->post(route('panel.pengajuan.cuti.store'), $data)->assertSessionHas('galat');
        $this->assertDatabaseCount('pengajuan_izin', 1);
        $this->assertSame(10, app(PengajuanService::class)->sisaCuti($this->karyawan, 2026));
        $putus = route('panel.pengajuan.putuskan', $p);
        $this->post($putus, ['keputusan' => 'setuju'])->assertForbidden();
        $this->actingAs($this->buatAdmin('direksi'), 'user')->post($putus, ['keputusan' => 'setuju'])->assertSessionHas('sukses');
        $this->assertSame(StatusPengajuan::Disetujui, $p->refresh()->status_approved);
        $this->actingAs($this->karyawan, 'karyawan')->get(route('izin.index'))->assertOk()->assertSee('Dicatat oleh admin');
        $rekap = app(RekapService::class);
        $hari = Carbon::parse('2026-11-12');
        $ctx = $rekap->muat(collect([$this->karyawan]), $hari, $hari);
        $this->assertSame(StatusHarian::Cuti, $rekap->baris($this->karyawan, $ctx, $hari, $hari)->first()['status']);
    }

    public function test_hanya_admin_dan_aturan_portal_karyawan_tetap_berlaku(): void
    {
        $this->actingAs($this->karyawan, 'karyawan');
        $this->postJson(route('panel.pengajuan.cuti.store'), $this->data)->assertUnauthorized();
        $this->postJson(route('izin.pratinjau'), $this->data + ['admin' => true])->assertStatus(422);
        $this->post(route('izin.store'), $this->data + ['admin' => true])->assertSessionHas('galat');
        foreach (['hr', 'direksi'] as $role) {
            $this->actingAs($this->buatAdmin($role), 'user')->get(route('panel.pengajuan.index'))
                ->assertOk()->assertDontSee('Input cuti karyawan');
            $this->get(route('panel.pengajuan.cuti.create'))->assertForbidden();
            $this->postJson(route('panel.pengajuan.cuti.pratinjau'), $this->data)->assertForbidden();
            $this->post(route('panel.pengajuan.cuti.store'), $this->data)->assertForbidden();
        }
        $this->assertDatabaseCount('pengajuan_izin', 0);
    }

    public function test_tolak_karyawan_nonaktif_jenis_lain_dan_tanggal_tidak_valid(): void
    {
        $this->buatKaryawan('999', ['aktif' => false]);
        $this->actingAs($this->buatAdmin(), 'user')->get(route('panel.pengajuan.cuti.create'))->assertDontSee('Karyawan 999');
        $url = route('panel.pengajuan.cuti.store');
        foreach (['nik' => '999', 'jenis' => '4', 'keterangan' => '', 'tgl_selesai' => '2026-11-01'] as $key => $value) {
            $this->post($url, [$key => $value] + $this->data)->assertSessionHasErrors($key);
        }
        $this->post($url, ['tgl_izin' => '2026-11-14', 'tgl_selesai' => '2026-11-15'] + $this->data)->assertSessionHas('galat');
        $this->assertDatabaseCount('pengajuan_izin', 0);
    }

    public function test_periksa_presensi_saat_meninjau_menyimpan_dan_menyetujui(): void
    {
        $this->actingAs($this->buatAdmin(), 'user');
        $url = route('panel.pengajuan.cuti.store');
        $baris = ['nik' => '00013', 'tanggal_presensi' => '2026-11-13', 'jam_in' => '08:59'];
        $t = PresensiTahan::create($baris + ['alasan' => 'Tugas lapangan']);
        $this->postJson(route('panel.pengajuan.cuti.pratinjau'), $this->data)->assertStatus(422)->assertSee('bertabrakan');
        $t->update(['status' => StatusPengajuan::Ditolak]);
        $this->postJson(route('panel.pengajuan.cuti.pratinjau'), $this->data)->assertOk();
        $presensi = Presensi::create($baris);
        $this->post($url, $this->data)->assertSessionHas('galat');
        $this->assertDatabaseCount('pengajuan_izin', 0);
        $presensi->delete();
        $this->post($url, $this->data)->assertSessionHas('sukses');
        $p = PengajuanIzin::sole();
        Presensi::create($baris);
        $this->actingAs($this->buatAdmin('direksi'), 'user')->post(route('panel.pengajuan.putuskan', $p), ['keputusan' => 'setuju'])->assertSessionHas('galat');
        $this->assertSame(StatusPengajuan::Menunggu, $p->refresh()->status_approved);
        $this->post(route('panel.pengajuan.putuskan', $p), ['keputusan' => 'tolak', 'catatan' => 'Sudah hadir'])->assertSessionHas('sukses');
        $this->assertSame(12, app(PengajuanService::class)->sisaCuti($this->karyawan, 2026));
    }

    public function test_cuti_khusus_tidak_memotong_saldo_dan_tetap_mengikuti_syarat(): void
    {
        Storage::fake(config('presensi.foto.disk'));
        $this->actingAs($this->buatAdmin(), 'user');
        $url = route('panel.pengajuan.cuti.store');
        $this->post($url, ['jenis' => 7, 'tgl_izin' => '2026-11-11'] + $this->data)->assertSessionHas('galat');
        $this->post($url, ['jenis' => 7] + $this->data)->assertSessionHas('sukses');
        $this->assertFalse(PengajuanIzin::sole()->potong_cuti);
        $this->post($url, ['jenis' => 5, 'tgl_izin' => '2026-03-01'] + $this->data)->assertSessionHas('sukses');
        $p = PengajuanIzin::where('status', 5)->sole();
        $this->assertSame('2026-05-31', $p->tanggalAkhir()->toDateString());
        app(PengajuanService::class)->putuskan($p, StatusPengajuan::Disetujui, $this->buatAdmin('direksi'));
        $lanjut = ['jenis' => 6, 'tgl_izin' => '2026-06-01', 'tgl_selesai' => '2026-06-03'] + $this->data;
        $this->post($url, $lanjut)->assertSessionHas('galat');
        $this->post($url, $lanjut + ['lampiran' => UploadedFile::fake()->create('surat.pdf', 10, 'application/pdf')])->assertSessionHas('sukses');
        Storage::disk(config('presensi.foto.disk'))->assertExists(PengajuanIzin::where('status', 6)->sole()->lampiran);
        $this->assertSame(12, app(PengajuanService::class)->sisaCuti($this->karyawan, 2026));
    }

    public function test_saldo_dan_pinjaman_dihitung_pada_tahun_cuti(): void
    {
        $this->karyawan->update(['jatah_cuti' => 2]);
        $this->actingAs($this->buatAdmin(), 'user');
        $url = route('panel.pengajuan.cuti.store');
        $data = ['tgl_izin' => '2025-11-03', 'tgl_selesai' => '2025-11-07'] + $this->data;
        $this->post($url, $data)->assertSessionHas('galat');
        $this->post($url, ['tgl_selesai' => '2025-11-05'] + $data)->assertSessionHas('sukses');
        $this->assertSame(1, PengajuanIzin::sole()->hari_pinjam);
        $this->assertSame(1, app(PengajuanService::class)->sisaCuti($this->karyawan, 2026));
    }
}
