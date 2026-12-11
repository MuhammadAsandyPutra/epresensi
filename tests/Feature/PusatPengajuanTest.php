<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\HariLibur;
use App\Models\PengajuanIzin;
use App\Models\User;
use App\Services\PengajuanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Support\MembuatData;
use Tests\TestCase;

class PusatPengajuanTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_estimasi_dan_pratinjau_sama_dengan_penyimpanan(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 10:00'));
        $this->siapkanMaster();
        $k = $this->buatKaryawan();
        HariLibur::query()->create(['tanggal'=>'2026-12-15','keterangan'=>'Libur uji']);
        $this->actingAs($k,'karyawan');
        $data = ['jenis'=>3,'tgl_izin'=>'2026-12-14','tgl_selesai'=>'2026-12-16','keterangan'=>'Acara keluarga'];
        $this->getJson(route('izin.estimasi', $data))->assertOk()->assertJsonPath('hari',2);
        $this->postJson(route('izin.pratinjau'), $data)->assertOk()
            ->assertJsonPath('data.hari',2)->assertJsonPath('data.sisa_setelah',10);
        $this->assertDatabaseCount('pengajuan_izin',0);
        $this->post(route('izin.store'),$data)->assertRedirect(route('izin.index'));
        $this->assertDatabaseHas('pengajuan_izin',['nik'=>$k->nik,'jumlah_hari'=>2,'potong_cuti'=>1]);
        $this->postJson(route('izin.pratinjau'),$data)->assertUnprocessable();
        $this->getJson(route('izin.estimasi',['tgl_izin'=>'2026-12-11','tgl_selesai'=>'2099-12-31']))->assertUnprocessable();
    }

    public function test_pratinjau_dokumen_tidak_disimpan(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 10:00'));
        $this->siapkanMaster();
        Storage::fake(config('presensi.foto.disk'));
        $this->actingAs($this->buatKaryawan(),'karyawan');
        $this->withHeader('Accept','application/json')->post(route('izin.pratinjau'),[
            'jenis'=>2,'tgl_izin'=>'2026-12-11','keterangan'=>'Surat dokter',
            'lampiran'=>UploadedFile::fake()->create('surat.pdf',100,'application/pdf'),
        ])->assertOk()->assertJsonPath('data.potong_cuti',false);
        $this->assertDatabaseCount('pengajuan_izin',0);
        $this->assertSame([], Storage::disk(config('presensi.foto.disk'))->allFiles());
    }

    public function test_notifikasi_pribadi_dibaca_dan_keputusan_baru_muncul_lagi(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 10:00'));
        $this->siapkanMaster();
        $k = $this->buatKaryawan();
        $lain = $this->buatKaryawan('1002');
        $direksi = $this->buatAdmin(User::ROLE_DIREKSI);
        $service = app(PengajuanService::class);
        $p = $service->ajukan($k,['jenis'=>3,'tgl_izin'=>'2026-12-14']);
        $service->putuskan($p,StatusPengajuan::Disetujui,$direksi,'Disetujui');
        $p->refresh();
        $this->actingAs($lain,'karyawan')->post(route('izin.baca',$p),['keputusan'=>$p->getRawOriginal('diputuskan_pada')])->assertNotFound();
        $this->get(route('izin.index',['notifikasi'=>1]))->assertOk()->assertViewHas('notifikasi',0);
        $this->actingAs($k,'karyawan')->get(route('izin.index',['notifikasi'=>1]))->assertOk()->assertViewHas('notifikasi',1)->assertSee('Tandai sudah dibaca');
        $this->post(route('izin.baca',$p),['keputusan'=>$p->getRawOriginal('diputuskan_pada')])->assertRedirect(route('izin.index',['notifikasi'=>1]));
        $this->assertNotNull($p->refresh()->notifikasi_dibaca_pada);
        $service->kembalikanKeMenunggu($p);
        $this->travelTo(Carbon::parse('2026-12-11 11:00'));
        $service->putuskan($p,StatusPengajuan::Ditolak,$direksi,'Jadwal berubah');
        $this->assertNull($p->refresh()->notifikasi_dibaca_pada);
        $this->get(route('izin.index',['status'=>2,'jenis'=>3]))->assertOk()->assertViewHas('notifikasi',1)->assertSee('Jadwal berubah');
    }
}
