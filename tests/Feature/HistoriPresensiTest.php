<?php

namespace Tests\Feature;

use App\Enums\StatusHarian;
use App\Models\HariLibur;
use App\Models\Presensi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\MembuatData;
use Tests\TestCase;

class HistoriPresensiTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_kalender_dan_statistik_hanya_menggunakan_presensi_karyawan_aktif(): void
    {
        $this->travelTo(Carbon::parse('2026-12-04 10:00:00'));
        $this->siapkanMaster();
        $karyawan = $this->buatKaryawan();
        $lain = $this->buatKaryawan('1002');

        foreach (
            [
                [$karyawan->nik, '2026-12-01', '08:55:00', '17:00:00'],
                [$karyawan->nik, '2026-12-02', '09:12:00', '17:00:00'],
                [$lain->nik, '2026-12-03', '08:44:00', '17:00:00'],
            ] as [$nik, $tanggal, $masuk, $pulang]
        ) {
            Presensi::query()->create([
                'nik' => $nik,
                'tanggal_presensi' => $tanggal,
                'jam_in' => $masuk,
                'jam_out' => $pulang,
                'kode_jam_kerja' => 'JK01',
                'metode' => 'qr',
            ]);
        }

        HariLibur::query()->create(['tanggal' => '2026-12-25', 'keterangan' => 'Libur pengujian']);

        $response = $this->actingAs($karyawan, 'karyawan')
            ->get(route('histori', ['bulan' => 12, 'tahun' => 2026]))
            ->assertOk()
            ->assertViewHas('ringkasan', ['hadir' => 2, 'terlambat' => 1, 'izin' => 0, 'alpa' => 1, 'tepat' => 50])
            ->assertSee('Kalender presensi')
            ->assertSee('Presensi lengkap')
            ->assertDontSee('08:44');

        $baris = $response->viewData('baris');
        $this->assertCount(31, $baris);
        $this->assertSame(StatusHarian::Alpa, $baris[2]['status']);
        $this->assertSame(StatusHarian::Belum, $baris[3]['status']);
        $this->assertSame(StatusHarian::TanpaJadwal, $baris[4]['status']);
        $this->assertSame(StatusHarian::Libur, $baris[24]['status']);
    }

    public function test_bulan_mendatang_tidak_dihitung_alpa_atau_tepat_waktu(): void
    {
        $this->travelTo(Carbon::parse('2026-12-04 10:00:00'));
        $this->siapkanMaster();

        $this->actingAs($this->buatKaryawan(), 'karyawan')
            ->get(route('histori', ['bulan' => 2, 'tahun' => 2027]))
            ->assertOk()
            ->assertViewHas('ringkasan', ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'alpa' => 0, 'tepat' => null])
            ->assertViewHas('baris', fn($baris) => $baris->count() === 28)
            ->assertSee('Mendatang');
    }
}
