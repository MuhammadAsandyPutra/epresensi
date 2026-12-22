<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\MembuatData;
use Tests\TestCase;

class MenuKaryawanTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_hanya_satu_menu_aktif_di_setiap_halaman_karyawan(): void
    {
        $this->travelTo(Carbon::parse('2026-11-16 08:30'));
        $this->siapkanMaster();
        $this->actingAs($this->buatKaryawan(), 'karyawan');
        foreach (['dashboard', 'histori', 'izin.index', 'izin.create', 'profil.edit', 'presensi.create', 'presensi.qr'] as $rute) {
            if ($rute === 'presensi.qr') {
                Pengaturan::simpan('qr.aktif', 1);
            }
            $html = $this->get(route($rute))->assertOk()->getContent();
            $dom = new \DOMDocument();
            $dom->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
            $aktif = (new \DOMXPath($dom))->query('//nav[@class="appBottomMenu"]/a[@aria-current="page"]');
            $this->assertSame(1, $aktif->length, $rute);
            $this->assertStringContainsString('active', $aktif->item(0)->getAttribute('class'));
            $this->assertSame(route($rute === 'izin.create' ? 'izin.index' : $rute), $aktif->item(0)->getAttribute('href'));
        }
        Pengaturan::lupakan();
    }
}
