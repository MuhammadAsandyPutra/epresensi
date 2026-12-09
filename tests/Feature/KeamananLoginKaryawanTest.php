<?php

namespace Tests\Feature;

use App\Models\PasskeyKaryawan;
use App\Support\WebAuthn\Base64Url;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AutentikatorPalsu;
use Tests\Support\MembuatData;
use Tests\TestCase;

class KeamananLoginKaryawanTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanMaster();
        config(['app.url' => 'http://localhost', 'presensi.keamanan.paksa_ganti_sandi' => true]);
    }

    private function karyawanSudahGantiSandi(string $nik = '1001')
    {
        return $this->buatKaryawan($nik);
    }

    // ---------------------------------------------------------------- sandi bawaan

    public function test_karyawan_dengan_sandi_bawaan_diarahkan_ke_profil(): void
    {
        $k = $this->buatKaryawan('1001', ['password_diganti_pada' => null]);

        $this->actingAs($k, 'karyawan')->get('/dashboard')->assertRedirect(route('profil.edit'));
        $this->actingAs($k, 'karyawan')->get('/presensi/histori')->assertRedirect(route('profil.edit'));
        $this->actingAs($k, 'karyawan')->get('/editprofile')->assertOk()->assertSee('Ganti kata sandi bawaan');
    }

    public function test_setelah_ganti_sandi_akses_normal_kembali(): void
    {
        $k = $this->buatKaryawan('1001', ['password_diganti_pada' => null]);

        $this->actingAs($k, 'karyawan')->put('/editprofile', [
            'nama_lengkap' => $k->nama_lengkap, 'password_lama' => 'rahasia123',
            'password' => 'SandiBaru!2026', 'password_confirmation' => 'SandiBaru!2026',
        ])->assertSessionHasNoErrors();

        $this->assertNotNull($k->fresh()->password_diganti_pada);
        $this->actingAs($k->fresh(), 'karyawan')->get('/dashboard')->assertOk();
    }

    public function test_sandi_baru_tidak_boleh_sama_dengan_yang_lama(): void
    {
        $k = $this->buatKaryawan('1001', ['password_diganti_pada' => null]);

        $this->actingAs($k, 'karyawan')->put('/editprofile', [
            'nama_lengkap' => $k->nama_lengkap, 'password_lama' => 'rahasia123',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('password');
        $this->assertNull($k->fresh()->password_diganti_pada);
    }

    public function test_pemaksaan_bisa_dimatikan_dan_dashboard_memuat_popup(): void
    {
        config(['presensi.keamanan.paksa_ganti_sandi' => false]);
        $k = $this->buatKaryawan('1001', ['password_diganti_pada' => null]);

        $this->actingAs($k, 'karyawan')->get('/dashboard')->assertOk()->assertSee('Ganti kata sandi bawaan');
    }

    public function test_hr_reset_sandi_menandai_sementara_dan_mencabut_biometrik(): void
    {
        $k = $this->karyawanSudahGantiSandi();
        $k->passkeys()->create(['credential_id' => 'abc', 'public_key' => 'x', 'alg' => -7, 'sign_count' => 0, 'created_at' => now()]);

        $this->actingAs($this->buatAdmin(), 'user')->post("/panel/karyawan/{$k->nik}/reset-password")->assertRedirect();

        $this->assertNull($k->fresh()->password_diganti_pada);
        $this->assertSame(0, PasskeyKaryawan::query()->count());
    }

    // ---------------------------------------------------------------- biometrik

    private function daftarkan($k, AutentikatorPalsu $a): void
    {
        $opsi = $this->actingAs($k, 'karyawan')->postJson('/passkey/daftar/opsi', ['password' => 'rahasia123'])->assertOk()->json('publicKey');
        $r = $a->daftar(Base64Url::decode($opsi['challenge']));

        $this->actingAs($k, 'karyawan')->postJson('/passkey/daftar', ['nama' => 'HP Uji', 'response' => $r])->assertOk();
    }

    public function test_pendaftaran_biometrik_perlu_kata_sandi_yang_benar(): void
    {
        $k = $this->karyawanSudahGantiSandi();

        $this->actingAs($k, 'karyawan')->postJson('/passkey/daftar/opsi', ['password' => 'salah'])->assertStatus(422);
        $this->actingAs($k, 'karyawan')->postJson('/passkey/daftar/opsi', [])->assertStatus(422);
    }

    public function test_pendaftaran_lalu_login_biometrik_berhasil(): void
    {
        $k = $this->karyawanSudahGantiSandi();
        $a = new AutentikatorPalsu();
        $this->daftarkan($k, $a);
        $this->assertSame(1, $k->passkeys()->count());

        auth('karyawan')->logout();
        $this->flushSession();

        $opsi = $this->postJson('/passkey/login/opsi')->assertOk()->json('publicKey');
        $r = $a->masuk(Base64Url::decode($opsi['challenge']), $k->nik);

        $this->postJson('/passkey/login', ['id' => Base64Url::encode($a->idKredensial), 'response' => $r])
            ->assertOk()->assertJsonStructure(['redirect']);
        $this->assertAuthenticatedAs($k, 'karyawan');
    }

    public function test_login_biometrik_ditolak_untuk_challenge_dipakai_ulang_dan_akun_nonaktif(): void
    {
        $k = $this->karyawanSudahGantiSandi();
        $a = new AutentikatorPalsu();
        $this->daftarkan($k, $a);
        auth('karyawan')->logout();
        $this->flushSession();

        $opsi = $this->postJson('/passkey/login/opsi')->json('publicKey');
        $challenge = Base64Url::decode($opsi['challenge']);
        $k->update(['aktif' => false]);
        $this->postJson('/passkey/login', ['id' => Base64Url::encode($a->idKredensial), 'response' => $a->masuk($challenge, $k->nik)])->assertStatus(422);
        $this->assertGuest('karyawan');

        $k->update(['aktif' => true]);
        // challenge sudah terpakai pada percobaan sebelumnya -> tidak boleh dipakai lagi
        $this->postJson('/passkey/login', ['id' => Base64Url::encode($a->idKredensial), 'response' => $a->masuk($challenge, $k->nik)])->assertStatus(422);
        $this->assertGuest('karyawan');
    }

    public function test_login_biometrik_ditolak_untuk_kredensial_tak_dikenal(): void
    {
        $opsi = $this->postJson('/passkey/login/opsi')->json('publicKey');
        $a = new AutentikatorPalsu();
        $r = $a->masuk(Base64Url::decode($opsi['challenge']), '1001');

        $this->postJson('/passkey/login', ['id' => Base64Url::encode($a->idKredensial), 'response' => $r])->assertStatus(422);
        $this->assertGuest('karyawan');
    }

    public function test_karyawan_hanya_bisa_menghapus_biometrik_miliknya(): void
    {
        $a = $this->karyawanSudahGantiSandi('1001');
        $b = $this->karyawanSudahGantiSandi('1002');
        $milikB = $b->passkeys()->create(['credential_id' => 'xyz', 'public_key' => 'x', 'alg' => -7, 'sign_count' => 0, 'created_at' => now()]);

        $this->actingAs($a, 'karyawan')->delete("/passkey/{$milikB->id}")->assertNotFound();
        $this->assertSame(1, PasskeyKaryawan::query()->count());
    }

    public function test_halaman_login_dan_profil_tampil(): void
    {
        $this->get('/')->assertOk()->assertSee('Masuk dengan Face ID');
        $this->actingAs($this->karyawanSudahGantiSandi(), 'karyawan')->get('/editprofile')->assertOk()->assertSee('Login biometrik');
    }
}
