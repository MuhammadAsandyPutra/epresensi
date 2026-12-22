<?php

namespace Tests\Feature;

use App\Models\BadgeKaryawan;
use App\Models\Presensi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\Support\MembuatData;
use Tests\TestCase;

class KontenTerlihatTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-07 18:00:00'));
        $this->siapkanMaster();
        $karyawan = $this->buatKaryawan();
        $this->actingAs($karyawan, 'karyawan');
        Presensi::query()->create([
            'nik' => $karyawan->nik, 'tanggal_presensi' => '2026-12-07',
            'jam_in' => '08:55', 'jam_out' => '17:00', 'kode_jam_kerja' => 'JK01', 'metode' => 'qr',
        ]);
    }

    public function test_beranda_menunda_evaluasi_dan_tetap_menampilkan_lencana_tersimpan(): void
    {
        Http::preventStrayRequests();
        $this->get(route('dashboard'))->assertOk()->assertViewHas('lencana', null)
            ->assertSeeInOrder(['konten-terlihat.js', 'dashboard.js']);
        $this->assertDatabaseCount('badge_karyawan', 0);
        Http::assertNothingSent();

        $url = route('dashboard', ['konten' => 'pencapaian']);
        $this->getJson($url)->assertOk()->assertJsonPath('data.baru.0.kode', 'langkah_pertama');
        $this->get(route('dashboard'))->assertOk()->assertSee('Lencana terbaru Langkah Pertama');
        $this->getJson($url)->assertOk()->assertJsonCount(0, 'data.baru');

        BadgeKaryawan::query()->update(['dicabut_pada' => now()]);
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Lencana terbaru Langkah Pertama');
        $lain = $this->buatKaryawan('1002');
        $this->getJson($url)->assertJsonCount(1, 'data.baru');
        $this->actingAs($lain, 'karyawan')->get(route('dashboard'))->assertOk()
            ->assertDontSee('Lencana terbaru Langkah Pertama');
    }

    public function test_riwayat_hanya_menandai_badge_yang_baru_diperoleh(): void
    {
        $this->get(route('histori'))->assertOk()->assertSee('data-badge-baru')
            ->assertSee('Langkah Pertama')->assertSee('api-streak');
        $this->get(route('histori'))->assertOk()->assertDontSee('data-badge-baru')
            ->assertSee('Langkah Pertama');
    }
}
