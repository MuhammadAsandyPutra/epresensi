<?php

namespace Tests\Feature;

use App\Enums\StatusHarian;
use App\Models\HariLibur;
use App\Models\User;
use App\Services\JadwalService;
use App\Services\PengajuanService;
use App\Services\RekapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\MembuatData;
use Tests\TestCase;

class RotasiSabtuTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_rotasi_berlaku_untuk_presensi_rekap_dan_pengajuan_tanpa_mengubah_versi_lama(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 10:00:00'));
        $this->siapkanMaster();
        $a = $this->buatKaryawan('1001');
        $b = $this->buatKaryawan('1002');
        $lain = $this->buatKaryawan('1003');
        $jadwal = app(JadwalService::class);
        $hariSabtu = config('presensi.hari')[6];
        foreach ([$a, $lain] as $orang) {
            $jadwal->simpan($orang, [$hariSabtu => 'JK01']);
        }

        $data = [
            'form_lengkap' => '1',
            'mulai' => '2026-12-12',
            'kelompok_awal' => 'A',
            'kode_jam_kerja' => 'JK01',
            'anggota' => [
                ['nik' => $a->nik, 'kelompok' => 'A'],
                ['nik' => $b->nik, 'kelompok' => 'B'],
                ['nik' => $lain->nik, 'kelompok' => null],
            ],
        ];

        $this->actingAs($this->buatAdmin(User::ROLE_HR), 'user');
        $this->get(route('panel.rotasi-sabtu.edit'))->assertOk()->assertSee('Jadwal giliran Sabtu');
        $this->put(route('panel.rotasi-sabtu.update'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'rotasi-sabtu.ubah']);

        $pertama = Carbon::parse('2026-12-12');
        $kedua = Carbon::parse('2026-12-19');
        $ketiga = Carbon::parse('2026-12-26');
        $this->assertSame('JK01', $jadwal->untukTanggal($a, $pertama)?->getKey());
        $this->assertNull($jadwal->untukTanggal($b, $pertama));
        $this->assertNull($jadwal->untukTanggal($a, $kedua));
        $this->assertSame('JK01', $jadwal->untukTanggal($b, $kedua)?->getKey());
        $this->assertSame('JK01', $jadwal->untukTanggal($lain, $kedua)?->getKey());
        $this->assertSame('JK01', $jadwal->untukTanggal($a, Carbon::parse('2026-12-05'))?->getKey());

        HariLibur::query()->create(['tanggal' => '2026-12-19', 'keterangan' => 'Libur uji']);
        $this->assertNull($jadwal->untukTanggal($b, $kedua));
        $this->assertSame('JK01', $jadwal->untukTanggal($a, $ketiga)?->getKey());

        $pengajuan = app(PengajuanService::class);
        $this->assertSame(2, $pengajuan->hitungHariKerja($a, $pertama, $ketiga));

        $this->travelTo(Carbon::parse('2026-12-21 10:00:00'));
        $this->put(route('panel.rotasi-sabtu.update'), [...$data, 'mulai' => '2026-12-26', 'kelompok_awal' => 'B'])
            ->assertSessionHasNoErrors();
        $this->assertSame('JK01', $jadwal->untukTanggal($a, $pertama)?->getKey());
        $this->assertNull($jadwal->untukTanggal($a, $ketiga));

        $rekap = app(RekapService::class);
        $ctx = $rekap->muat(collect([$a]), $pertama, $ketiga);
        $status = $rekap->baris($a, $ctx, $pertama, $ketiga)->pluck('status');
        $this->assertSame(StatusHarian::Alpa, $status[0]);
        $this->assertSame(StatusHarian::Libur, $status[7]);
        $this->assertSame(StatusHarian::TanpaJadwal, $status[14]);
    }

    public function test_tanggal_valid_dan_akses_panel_dibatasi(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 10:00:00'));
        $this->siapkanMaster();
        $data = [
            'form_lengkap' => '1',
            'mulai' => '2026-12-10',
            'kelompok_awal' => 'A',
            'kode_jam_kerja' => 'JK01',
        ];

        $this->actingAs($this->buatAdmin(), 'user');
        $this->put(route('panel.rotasi-sabtu.update'), $data)->assertSessionHasErrors('mulai');
        $this->put(route('panel.rotasi-sabtu.update'), [...$data, 'mulai' => '2026-12-05'])->assertSessionHasErrors('mulai');
        $this->actingAs($this->buatAdmin(User::ROLE_DIREKSI), 'user');
        $this->get(route('panel.rotasi-sabtu.edit'))->assertForbidden();
        $this->put(route('panel.rotasi-sabtu.update'), $data)->assertForbidden();
        $this->assertDatabaseCount('rotasi_sabtu', 0);
    }
}
