<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\MembuatData;
use Tests\TestCase;

class PemisahanPortalTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanMaster();
    }

    public function test_tamu_diarahkan_ke_login_portal_yang_sesuai(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/panel/dashboard')->assertRedirect(route('panel.login'));
    }

    public function test_karyawan_tidak_bisa_membuka_panel(): void
    {
        $k = $this->buatKaryawan();

        $this->actingAs($k, 'karyawan')->get('/dashboard')->assertOk();
        $this->actingAs($k, 'karyawan')->get('/panel/dashboard')->assertRedirect(route('panel.login'));
    }

    public function test_admin_tidak_bisa_membuka_portal_karyawan(): void
    {
        $this->actingAs($this->buatAdmin(), 'user')->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_hr_tidak_bisa_membuka_konfigurasi_khusus_admin(): void
    {
        $hr = $this->buatAdmin(User::ROLE_HR);

        $this->actingAs($hr, 'user')->get('/panel/dashboard')->assertOk();
        $this->actingAs($hr, 'user')->get('/panel/cabang')->assertForbidden();
        $this->actingAs($hr, 'user')->get('/panel/jam-kerja')->assertForbidden();
    }

    public function test_direksi_membuka_panel_tetapi_bukan_konfigurasi_admin(): void
    {
        $direksi = $this->buatAdmin(User::ROLE_DIREKSI);

        $this->actingAs($direksi, 'user')->get('/panel/dashboard')->assertOk();
        $this->actingAs($direksi, 'user')->get('/panel/cabang')->assertForbidden();
        $this->actingAs($direksi, 'user')->get('/panel/jam-kerja')->assertForbidden();
    }

    public function test_login_karyawan_nonaktif_ditolak(): void
    {
        $this->buatKaryawan('2002', ['aktif' => false]);

        $this->post('/login', ['nik' => '2002', 'password' => 'rahasia123'])->assertSessionHas('galat');
        $this->assertGuest('karyawan');
    }

    public function test_login_karyawan_berhasil(): void
    {
        $this->buatKaryawan('2003');

        $this->post('/login', ['nik' => '2003', 'password' => 'rahasia123'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated('karyawan');
    }

    public function test_karyawan_bisa_masuk_dengan_username_tanpa_membedakan_kapitalisasi(): void
    {
        $karyawan = $this->buatKaryawan('2004', ['username' => 'sari.ops']);

        $this->get(route('login'))->assertOk()->assertSee('NIK atau username');
        $this->post(route('login.proses'), ['nik' => 'Sari.Ops', 'password' => 'rahasia123'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($karyawan, 'karyawan');
    }

    public function test_batas_percobaan_login_dipakai_bersama_oleh_nik_dan_username(): void
    {
        $karyawan = $this->buatKaryawan('2005', ['username' => 'pegawai.ops', 'aktif' => false]);
        $this->post(route('login.proses'), ['nik' => $karyawan->username, 'password' => 'rahasia123'])
            ->assertSessionHas('galat');
        $this->assertGuest('karyawan');

        for ($i = 0; $i < 4; $i++) {
            $this->post(route('login.proses'), ['nik' => $karyawan->nik, 'password' => 'salah'])->assertRedirect();
        }

        $this->post(route('login.proses'), ['nik' => 'PEGAWAI.OPS', 'password' => 'rahasia123'])
            ->assertStatus(429);
    }

    public function test_hr_dapat_mengatur_username_tanpa_mengubah_password_atau_nik(): void
    {
        $karyawan = $this->buatKaryawan('2006');
        $this->buatKaryawan('ABCD', ['username' => 'kantor.ops']);
        $this->actingAs($this->buatAdmin(User::ROLE_HR), 'user');

        $data = ['nama_lengkap' => $karyawan->nama_lengkap, 'kode_cabang' => 'PST', 'aktif' => 1];
        $ubah = route('panel.karyawan.update', $karyawan);
        $this->put($ubah, $data + ['username' => 'KANTOR.OPS'])->assertSessionHasErrors('username');
        $this->put($ubah, $data + ['username' => 'abcd'])->assertSessionHasErrors('username');
        $this->post(route('panel.karyawan.store'), $data + ['nik' => 'KANTOR.OPS', 'password' => 'rahasia123'])
            ->assertSessionHasErrors('nik');
        $this->put($ubah, $data + ['username' => 'Pegawai.2006'])
            ->assertRedirect(route('panel.karyawan.index'));
        $this->assertSame('pegawai.2006', $karyawan->fresh()->username);
        $this->assertSame($karyawan->password, $karyawan->fresh()->password);
        $this->put($ubah, $data + ['username' => ''])->assertRedirect(route('panel.karyawan.index'));
        $this->assertNull($karyawan->fresh()->username);
    }

    public function test_karyawan_tidak_bisa_membuka_foto_milik_orang_lain(): void
    {
        $a = $this->buatKaryawan('3001');
        $b = $this->buatKaryawan('3002', ['foto' => 'profil/x.jpg']);

        $this->actingAs($a, 'karyawan')->get(route('berkas.profil', $b))->assertForbidden();
    }
}
