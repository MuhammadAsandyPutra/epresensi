<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\MembuatData;
use Tests\TestCase;

class ProsesPresensiTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_dialog_tersedia_untuk_gps_foto_dan_qr(): void
    {
        $this->travelTo(Carbon::parse('2026-11-16 08:30'));
        $this->siapkanMaster();
        $this->actingAs($this->buatKaryawan(), 'karyawan');
        foreach (['dashboard' => 'absen-gps', 'presensi.create' => 'tombol', 'presensi.qr' => 'tombolScan'] as $rute => $id) {
            if ($rute === 'presensi.qr') {
                Pengaturan::simpan('qr.aktif', 1);
            }
            $html = $this->get(route($rute))->assertOk()
                ->assertSee('id="'.$id.'"', false)
                ->assertSeeInOrder(['id="proses-presensi"', 'assets/js/proses-presensi.js', 'window.ProsesPresensi'], false)
                ->getContent();
            $this->assertSame(1, substr_count($html, 'id="proses-presensi"'));
        }
        $this->get(route('histori'))->assertOk()->assertDontSee('assets/js/proses-presensi.js');
        Pengaturan::lupakan();
    }
}
