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

    public function test_hr_mengisi_saat_menambah_dan_admin_dapat_mengoreksi_atau_menghapus(): void
    {
        $akun = ['nama_lengkap' => 'Karyawan Uji', 'kode_cabang' => 'PST', 'aktif' => 1];
        $this->actingAs($this->buatAdmin(User::ROLE_HR), 'user')
            ->get(route('panel.karyawan.create'))->assertOk()->assertSee('name="ulang_tahun"', false);
        $this->post(route('panel.karyawan.store'), $akun + [
            'nik' => '0101', 'password' => 'rahasia123', 'ulang_tahun' => '29-02',
        ])->assertRedirect(route('panel.karyawan.index'));
        $this->assertDatabaseHas('karyawan', ['nik' => '0101', 'ulang_tahun' => '29-02']);
        $this->actingAs($this->buatAdmin(), 'user')
            ->get(route('panel.karyawan.edit', '0101'))->assertOk()->assertSee('value="29-02"', false);
        $url = route('panel.karyawan.update', '0101');
        foreach (['30-02', '31-04', '2000-12-15'] as $salah) {
            $this->put($url, $akun + ['ulang_tahun' => $salah])->assertSessionHasErrors('ulang_tahun');
        }
        $this->assertDatabaseHas('karyawan', ['nik' => '0101', 'ulang_tahun' => '29-02']);
        $this->put($url, $akun + ['ulang_tahun' => '14-10'])->assertSessionHas('sukses');
        $this->put($url, $akun)->assertSessionHas('sukses');
        $this->assertDatabaseHas('karyawan', ['nik' => '0101', 'ulang_tahun' => '14-10']);
        $this->put($url, $akun + ['ulang_tahun' => ''])->assertSessionHas('sukses');
        $this->assertDatabaseHas('karyawan', ['nik' => '0101', 'ulang_tahun' => null]);
    }

    public function test_tanggal_lahir_tidak_dapat_diubah_lewat_profil_dan_hanya_berlaku_untuk_akun_terpilih(): void
    {
        $a = $this->buatKaryawan();
        $b = $this->buatKaryawan('2002');
        $akun = ['nama_lengkap' => $a->nama_lengkap];
        $this->actingAs($this->buatAdmin(User::ROLE_HR), 'user')
            ->put(route('panel.karyawan.update', $a), $akun + [
                'aktif' => 1, 'kode_cabang' => 'PST', 'ulang_tahun' => '14-10',
            ])->assertSessionHas('sukses');
        $this->actingAs($a->refresh(), 'karyawan')->get(route('profil.edit'))
            ->assertOk()->assertDontSee('name="ulang_tahun"', false);
        foreach (['25-12', '', null] as $nilai) {
            $this->put(route('profil.update'), $akun + ['ulang_tahun' => $nilai])->assertSessionHasErrors('ulang_tahun');
        }
        $this->put(route('profil.update'), $akun + ['no_hp' => '08123456789'])->assertSessionHas('sukses');
        $this->assertSame('14-10', $a->refresh()->ulang_tahun);
        $this->assertSame('08123456789', $a->no_hp);
        $this->assertArrayNotHasKey('ulang_tahun', $a->toArray());
        $this->get(route('dashboard'))->assertOk()->assertSee('data-ultah="14-10"', false);
        $this->actingAs($b, 'karyawan')->get(route('dashboard'))->assertOk()->assertSee('data-ultah=""', false);
    }

    public function test_direksi_dan_karyawan_tidak_bisa_mengubah_tanggal_lahir_di_panel(): void
    {
        $k = $this->buatKaryawan();
        $k->ulang_tahun = '12-02';
        $k->save();
        $data = ['nama_lengkap' => $k->nama_lengkap, 'kode_cabang' => 'PST', 'aktif' => 1, 'ulang_tahun' => '09-06'];
        $url = route('panel.karyawan.update', $k);
        $this->actingAs($k, 'karyawan')->putJson($url, $data)->assertUnauthorized();
        $this->actingAs($this->buatAdmin(User::ROLE_DIREKSI), 'user')->put($url, $data)->assertForbidden();
        $this->assertSame('12-02', $k->refresh()->ulang_tahun);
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
