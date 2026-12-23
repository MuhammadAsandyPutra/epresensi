<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\MembuatData;
use Tests\TestCase;

class TemaKantorTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private const KALENDER = ['milad' => '17-07', 'ramadan' => '2027-02-08', 'idulfitri' => '2027-03-10'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanMaster();
    }

    public function test_hanya_admin_dan_hr_dapat_mengatur_kalender_tanpa_mengubah_kebijakan(): void
    {
        $url = route('panel.pengaturan.tema');
        $this->actingAs($this->buatAdmin(User::ROLE_DIREKSI), 'user')->put($url, self::KALENDER)->assertForbidden();
        $this->assertDatabaseCount('pengaturan', 0);
        Pengaturan::simpan('cuti.jatah_tahunan', 13);
        $this->actingAs($this->buatAdmin(User::ROLE_HR), 'user')
            ->put($url, self::KALENDER)->assertSessionHas('sukses');
        $this->get(route('panel.pengaturan'))->assertOk()->assertSee('Simpan kalender tema')->assertSee('17-07');
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'tema.ubah']);
        $this->assertSame(13, Pengaturan::ambil('cuti.jatah_tahunan'));
        $this->assertDatabaseCount('hari_libur', 0);
        $this->actingAs($this->buatAdmin(), 'user')->put($url, ['milad' => '', 'ramadan' => '', 'idulfitri' => ''])
            ->assertSessionHas('sukses');
        $this->assertNull(Pengaturan::ambil('tema.milad'));
        $this->assertNull(Pengaturan::ambil('tema.ramadan'));
    }

    public function test_kalender_memerlukan_pasangan_tanggal_valid(): void
    {
        $this->actingAs($this->buatAdmin(), 'user');
        $url = route('panel.pengaturan.tema');
        foreach (['milad' => '31-04', 'ramadan' => '', 'idulfitri' => '2027-03-11'] as $key => $value) {
            $this->put($url, array_replace(self::KALENDER, [$key => $value]))->assertSessionHasErrors($key);
        }
        $this->assertDatabaseCount('pengaturan', 0);
        $this->put($url, array_replace(self::KALENDER, ['idulfitri' => '2027-03-09']))->assertSessionHas('sukses');
    }

    public function test_ulang_tahun_opsional_tersimpan_hanya_untuk_pemilik(): void
    {
        $a = $this->buatKaryawan();
        $b = $this->buatKaryawan('2002');
        $this->actingAs($a, 'karyawan')->get(route('profil.edit'))->assertOk()->assertSee('Ulang tahun (opsional)');
        $url = route('profil.update');
        $akun = ['nama_lengkap' => $a->nama_lengkap];
        $this->put($url, $akun + ['ulang_tahun' => '30-02'])->assertSessionHasErrors('ulang_tahun');
        $this->put($url, $akun + ['ulang_tahun' => '29-02'])->assertSessionHas('sukses');
        $this->put($url, $akun)->assertSessionHas('sukses');
        $this->assertSame('29-02', $a->refresh()->ulang_tahun);
        $this->assertArrayNotHasKey('ulang_tahun', $a->toArray());
        $this->get(route('dashboard'))->assertOk()->assertSee('data-ultah="29-02"', false);
        $this->actingAs($b, 'karyawan')->get(route('dashboard'))->assertOk()->assertSee('data-ultah=""', false);
        $this->actingAs($a, 'karyawan')->put($url, $akun + ['ulang_tahun' => ''])->assertSessionHas('sukses');
        $this->assertNull($a->refresh()->ulang_tahun);
    }

    public function test_dekorasi_natal_tidak_meliburkan_karyawan_yang_terjadwal(): void
    {
        $this->travelTo(Carbon::parse('2026-12-25 08:20', 'Asia/Makassar'));
        $this->actingAs($this->buatKaryawan(), 'karyawan');
        foreach (self::KALENDER as $k => $v) {
            Pengaturan::simpan('tema.'.$k, $v);
        }
        $this->get(route('dashboard'))->assertOk()->assertSee('data-waktu="'.now()->timestamp.'"', false)
            ->assertSee('dekorasi-kantor.js')->assertSee('data-milad="17-07"', false)
            ->assertSee('data-ramadan="2027-02-08"', false)->assertSee('data-idulfitri="2027-03-10"', false)
            ->assertSee('data-libur="0"', false)->assertSee('id="absen-gps"', false)
            ->assertSee('data-dashboard-feed="ayat"', false)->assertSee('data-dashboard-feed="berita"', false);
        $this->assertDatabaseCount('presensi', 0);
        $this->assertDatabaseCount('hari_libur', 0);
    }
}
