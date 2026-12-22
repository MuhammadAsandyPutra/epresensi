<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\MembuatData;
use Tests\TestCase;

class SplashScreenTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_splash_tersedia_di_pintu_masuk_kedua_portal(): void
    {
        $this->siapkanMaster();
        foreach (['login', 'panel.login'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('ep-splash-template');
        }

        $this->actingAs($this->buatKaryawan(), 'karyawan');
        $this->get(route('dashboard'))->assertOk()->assertSee('ep-splash-template');
        foreach (['histori', 'presensi.create', 'izin.index'] as $route) {
            $this->get(route($route))->assertOk()->assertDontSee('ep-splash-template');
        }
        $this->actingAs($this->buatAdmin(), 'user')
            ->get(route('panel.dashboard'))->assertOk()->assertSee('ep-splash-template');
    }

    public function test_pesan_galat_dan_login_dari_qr_tidak_tertutup_splash(): void
    {
        $this->withSession(['galat' => 'Login gagal'])->get(route('login'))
            ->assertOk()->assertSee('Login gagal')->assertDontSee('ep-splash-template');
        session()->forget('galat');
        $this->withSession(['url.intended' => route('presensi.qr', ['t' => 'contoh'])])
            ->get(route('login'))->assertOk()->assertDontSee('ep-splash-template');
    }
}
