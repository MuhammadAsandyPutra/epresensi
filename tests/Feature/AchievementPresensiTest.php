<?php

namespace Tests\Feature;

use App\Enums\StatusHarian;
use App\Models\BadgeKaryawan;
use App\Models\Presensi;
use App\Services\AchievementService;
use App\Services\StreakService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\MembuatData;
use Tests\TestCase;

class AchievementPresensiTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function presensi(string $nik, string $tanggal, string $masuk = '08:55'): void
    {
        Presensi::query()->create([
            'nik' => $nik, 'tanggal_presensi' => $tanggal,
            'jam_in' => $masuk, 'jam_out' => '17:00', 'kode_jam_kerja' => 'JK01', 'metode' => 'qr',
        ]);
    }

    public function test_badge_idempoten_tercatat_dan_terisolasi_antar_karyawan(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 18:00:00'));
        $this->siapkanMaster();
        $karyawan = $this->buatKaryawan();
        $lain = $this->buatKaryawan('1002');

        foreach (['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-07'] as $tanggal) {
            $this->presensi($karyawan->nik, $tanggal);
        }

        $service = app(AchievementService::class);
        $hasil = $service->koleksi($karyawan);
        $this->assertSame(2, $hasil['jumlah']);
        $this->assertCount(2, $hasil['baru']);
        $this->assertDatabaseHas('badge_karyawan', ['nik' => $karyawan->nik, 'kode' => 'konsisten', 'tanggal_diraih' => '2026-12-07', 'dicabut_pada' => null]);
        $this->assertSame([], $service->koleksi($karyawan)['baru']);
        $this->assertSame(0, $service->koleksi($lain)['jumlah']);
        $this->assertDatabaseCount('badge_karyawan', 2);

        $this->actingAs($karyawan, 'karyawan')->getJson(route('dashboard', ['konten' => 'pencapaian', 'nik' => $lain->nik]))
            ->assertOk()->assertJsonPath('data.jumlah', 2)->assertJsonPath('data.streak.kehadiran', 5);
        $this->get(route('histori'))->assertOk()->assertSee('Koleksi badge')->assertSee('Konsisten');

        // Alpa biasa boleh memutus streak, tetapi rekor/award historis tetap sah.
        $this->travelTo(Carbon::parse('2026-12-09 10:00:00'));
        $this->assertSame(0, $service->koleksi($karyawan)['streak']['kehadiran']);
        $this->assertSame(2, $service->koleksi($karyawan)['jumlah']);

        // Koreksi data yang membuat rekor tidak lagi sah menonaktifkan badge,
        // bukan membuat duplikat atau menghapus catatan historis.
        $p = Presensi::query()->where('nik', $karyawan->nik)->where('tanggal_presensi', '2026-12-03')->firstOrFail();
        $p->update(['jam_out' => null]);
        $this->assertSame(1, $service->koleksi($karyawan)['jumlah']);
        $this->assertNotNull(BadgeKaryawan::query()->where('nik', $karyawan->nik)->where('kode', 'konsisten')->firstOrFail()->dicabut_pada);
        $p->update(['jam_out' => '17:00']);
        $this->assertSame(2, $service->koleksi($karyawan)['jumlah']);
        $this->assertDatabaseCount('badge_karyawan', 2);
    }

    public function test_perfect_month_hanya_setelah_bulan_berakhir_dan_semua_jadwal_terpenuhi(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 18:00:00'));
        $this->siapkanMaster();
        $karyawan = $this->buatKaryawan();
        for ($hari = Carbon::parse('2026-11-01'); $hari->month === 11; $hari->addDay()) {
            if ($hari->isWeekday()) {
                $this->presensi($karyawan->nik, $hari->toDateString());
            }
        }
        $service = app(AchievementService::class);
        $badge = fn () => collect($service->koleksi($karyawan)['badge'])->firstWhere('kode', 'perfect_month');
        $this->assertFalse($badge()['terbuka']);
        $this->assertSame(100, $badge()['persen']);

        $this->travelTo(Carbon::parse('2026-12-01 08:00:00'));
        $this->assertTrue($badge()['terbuka']);
        $this->assertSame('2026-11-30', $badge()['tanggal']);

        Presensi::query()->where('nik', $karyawan->nik)->where('tanggal_presensi', '2026-11-02')->update(['jam_in' => '09:20']);
        $this->assertFalse($badge()['terbuka']);
    }

    public function test_target_30_dan_100_dihitung_dari_hari_kerja_bukan_hari_kalender(): void
    {
        $baris = [];
        $hari = Carbon::parse('2026-01-01');
        $target = [];
        $jumlah = 0;
        for ($i = 0; $jumlah < 100; $i++, $hari->addDay()) {
            $kerja = $hari->isWeekday();
            $baris[] = ['tanggal' => $hari->copy(), 'status' => $kerja ? StatusHarian::Hadir : StatusHarian::TanpaJadwal,
                'jam_in' => $kerja ? '08:55' : null, 'jam_out' => $kerja ? '17:00' : null];
            if ($kerja) {
                $jumlah++;
                $target[$jumlah] = $hari->toDateString();
            }
        }
        $hasil = app(StreakService::class)->evaluasiBaris($baris, $hari);
        $this->assertSame($target[30], $hasil['tanggal_badge']['disiplin_emas']);
        $this->assertSame($target[100], $hasil['tanggal_badge']['century_club']);
        $this->assertSame(100, $hasil['streak']['kehadiran']);
    }

    public function test_endpoint_pencapaian_memerlukan_login_karyawan(): void
    {
        $this->getJson(route('dashboard', ['konten' => 'pencapaian']))->assertUnauthorized();
        $this->assertDatabaseCount('badge_karyawan', 0);
    }
}
