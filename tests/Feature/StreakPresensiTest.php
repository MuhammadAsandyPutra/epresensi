<?php

namespace Tests\Feature;

use App\Enums\JenisPengajuan;
use App\Enums\StatusHarian;
use App\Enums\StatusPengajuan;
use App\Models\HariLibur;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\User;
use App\Services\StreakService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\MembuatData;
use Tests\TestCase;

class StreakPresensiTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_aturan_streak_dan_rekor_terbaik(): void
    {
        $s = app(StreakService::class);
        $status = [
            [StatusHarian::Hadir, true],
            [StatusHarian::Terlambat, true],
            [StatusHarian::Libur, false],
            [StatusHarian::TanpaJadwal, false],
            [StatusHarian::Izin, false],
            [StatusHarian::Sakit, false],
            [StatusHarian::Cuti, false],
            [StatusHarian::Hadir, true],
            [StatusHarian::Alpa, false],
            [StatusHarian::Hadir, true],
            [StatusHarian::Hadir, false], // belum lengkap hari lampau
            [StatusHarian::Hadir, true],
            [StatusHarian::Belum, false], // hari ini belum final
            [StatusHarian::Hadir, true], // mendatang, diabaikan
        ];
        $baris = [];
        foreach ($status as $i => [$nilai, $lengkap]) {
            $baris[] = [
                'tanggal' => Carbon::parse('2026-12-01')->addDays($i),
                'status' => $nilai,
                'jam_in' => $lengkap || $nilai === StatusHarian::Hadir ? '08:55' : null,
                'jam_out' => $lengkap ? '17:00' : null,
            ];
        }
        $this->assertSame([
            'kehadiran' => 1, 'kehadiran_terbaik' => 3,
            'tepat_waktu' => 1, 'tepat_waktu_terbaik' => 1, 'total_lengkap' => 5,
        ], $s->hitung($baris, Carbon::parse('2026-12-13')));

        // Hari ini yang baru melakukan presensi masuk juga tidak memutus streak.
        $baris[12]['status'] = StatusHarian::Hadir;
        $baris[12]['jam_in'] = '09:00';
        $this->assertSame(1, $s->hitung($baris, Carbon::parse('2026-12-13'))['kehadiran']);
        $baris[12]['jam_out'] = '17:00';
        $this->assertSame(2, $s->hitung($baris, Carbon::parse('2026-12-13'))['kehadiran']);
    }

    public function test_streak_lintas_tahun_dan_filter_bulan_serta_koreksi(): void
    {
        $this->travelTo(Carbon::parse('2027-01-06 10:00:00'));
        $this->siapkanMaster();
        $karyawan = $this->buatKaryawan();
        $lain = $this->buatKaryawan('1002');
        HariLibur::query()->create(['tanggal' => '2027-01-01', 'keterangan' => 'Tahun baru']);
        PengajuanIzin::query()->create([
            'nik' => $karyawan->nik, 'tgl_izin' => '2027-01-05', 'tgl_selesai' => '2027-01-05',
            'status' => JenisPengajuan::Izin, 'status_approved' => StatusPengajuan::Disetujui,
            'keterangan' => 'Izin uji', 'jumlah_hari' => 1,
        ]);
        foreach ([
            [$karyawan->nik, '2026-12-31', '08:55', '17:00'],
            [$karyawan->nik, '2027-01-04', '09:12', '17:00'],
            [$karyawan->nik, '2027-01-06', '08:55', null],
            [$lain->nik, '2027-01-05', '08:55', '17:00'],
        ] as [$nik, $tanggal, $masuk, $pulang]) {
            Presensi::query()->create([
                'nik' => $nik, 'tanggal_presensi' => $tanggal, 'jam_in' => $masuk,
                'jam_out' => $pulang, 'kode_jam_kerja' => 'JK01', 'metode' => 'qr',
            ]);
        }

        $hasil = ['kehadiran' => 2, 'kehadiran_terbaik' => 2, 'tepat_waktu' => 0, 'tepat_waktu_terbaik' => 1, 'total_lengkap' => 2];
        $service = app(StreakService::class);
        $this->assertSame($hasil, $service->ringkasan($karyawan));

        $this->actingAs($karyawan, 'karyawan')->get(route('histori', ['bulan' => 12, 'tahun' => 2026]))
            ->assertOk()->assertViewHas('streak', $hasil)->assertSee('Streak kehadiran');
        $this->get(route('histori', ['bulan' => 1, 'tahun' => 2027]))
            ->assertOk()->assertViewHas('streak', $hasil);

        // Koreksi jam masuk langsung meningkatkan streak tanpa cache atau perubahan KPI.
        Presensi::query()->where('nik', $karyawan->nik)->where('tanggal_presensi', '2027-01-04')->update(['jam_in' => '08:55']);
        $this->assertSame(2, $service->ringkasan($karyawan)['tepat_waktu']);

        $this->travelTo(Carbon::parse('2027-01-07 10:00:00'));
        $this->assertSame(0, $service->ringkasan($karyawan)['kehadiran']);
        $this->assertSame(2, $service->ringkasan($karyawan)['kehadiran_terbaik']);
    }

    public function test_sabtu_rotasi_libur_tidak_mereset_tetapi_sabtu_wajib_alpa_mereset(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 10:00:00'));
        $this->siapkanMaster();
        $karyawan = $this->buatKaryawan();
        $this->actingAs($this->buatAdmin(User::ROLE_HR), 'user')
            ->put(route('panel.rotasi-sabtu.update'), [
                'form_lengkap' => '1', 'mulai' => '2026-12-12',
                'kelompok_awal' => 'A', 'kode_jam_kerja' => 'JK01',
                'anggota' => [['nik' => $karyawan->nik, 'kelompok' => 'B']],
            ])->assertSessionHasNoErrors()->assertRedirect();

        $this->travelTo(Carbon::parse('2026-12-18 18:00:00'));
        foreach (['2026-12-11', '2026-12-14', '2026-12-15', '2026-12-16', '2026-12-17', '2026-12-18'] as $tanggal) {
            Presensi::query()->create([
                'nik' => $karyawan->nik, 'tanggal_presensi' => $tanggal,
                'jam_in' => '08:55', 'jam_out' => '17:00', 'kode_jam_kerja' => 'JK01', 'metode' => 'qr',
            ]);
        }
        $service = app(StreakService::class);
        $this->assertSame(6, $service->ringkasan($karyawan)['kehadiran']);

        $this->travelTo(Carbon::parse('2026-12-20 10:00:00'));
        $this->assertSame(0, $service->ringkasan($karyawan)['kehadiran']);
        $this->assertSame(6, $service->ringkasan($karyawan)['kehadiran_terbaik']);
    }

    public function test_karyawan_baru_tidak_memiliki_streak(): void
    {
        $this->siapkanMaster();
        $this->assertSame([
            'kehadiran' => 0, 'kehadiran_terbaik' => 0,
            'tepat_waktu' => 0, 'tepat_waktu_terbaik' => 0, 'total_lengkap' => 0,
        ], app(StreakService::class)->ringkasan($this->buatKaryawan()));
    }
}
