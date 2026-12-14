<?php

namespace Tests\Feature;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\Support\MembuatData;
use Tests\TestCase;

class PengumumanTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-14 08:30:15', 'Asia/Makassar'));
        $this->siapkanMaster();
    }

    public function test_admin_dan_hr_dapat_menerbitkan_ke_semua_karyawan(): void
    {
        foreach ([User::ROLE_ADMIN, User::ROLE_HR] as $role) {
            $user = $this->buatAdmin($role);
            $this->actingAs($user, 'user')->get(route('panel.dashboard'))
                ->assertOk()->assertSee(route('panel.pengumuman.index'));
            $this->get(route('panel.pengumuman.create'))->assertOk()->assertSee('Terbitkan');
            $this->post(route('panel.pengumuman.store'), [
                'judul' => "Berita dari $role", 'pesan' => "Pesan untuk seluruh karyawan dari $role.",
                'dibuat_oleh' => 999, 'ditarik_pada' => '2026-12-14 07:00:00',
            ])->assertRedirect(route('panel.pengumuman.index'))->assertSessionHas('sukses');
            $this->assertDatabaseHas('pengumuman', [
                'judul' => "Berita dari $role", 'dibuat_oleh' => $user->id, 'ditarik_pada' => null,
            ]);
            $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'pengumuman.tambah', 'user_id' => $user->id]);
        }

        $this->get(route('panel.pengumuman.index'))->assertOk()->assertSee('Tayang')->assertSee('Berita dari hr');
        foreach (['1001', '1002'] as $nik) {
            $this->actingAs($this->buatKaryawan($nik), 'karyawan')->get(route('dashboard'))
                ->assertOk()->assertSee('role="alert"', false)
                ->assertSeeInOrder(['Berita dari hr', 'Pesan untuk seluruh karyawan dari hr.', 'Berita dari admin', 'Presensi hari ini'])
                ->assertSee('1 pengumuman lainnya')->assertSee('Berita terkini');
        }
    }

    public function test_hanya_akun_panel_admin_dan_hr_yang_bisa_mengelola(): void
    {
        $url = route('panel.pengumuman.index');
        $this->get($url)->assertRedirect(route('panel.login'));
        $this->actingAs($this->buatKaryawan(), 'karyawan')->get($url)->assertRedirect(route('panel.login'));
        $this->postJson($url, ['judul' => 'Tidak sah', 'pesan' => 'Uji'])->assertUnauthorized();
        $this->assertDatabaseCount('pengumuman', 0);

        $this->actingAs($this->buatAdmin(), 'user')->post($url, ['judul' => 'Asli', 'pesan' => 'Uji']);
        $item = Pengumuman::sole();
        $this->actingAs($this->buatAdmin(User::ROLE_DIREKSI), 'user')
            ->get(route('panel.dashboard'))->assertOk()->assertDontSee($url);
        $this->get($url)->assertForbidden();
        $this->get(route('panel.pengumuman.create'))->assertForbidden();
        $this->post($url)->assertForbidden();
        $this->get(route('panel.pengumuman.edit', $item))->assertForbidden();
        $this->put(route('panel.pengumuman.update', $item))->assertForbidden();
        $this->patch(route('panel.pengumuman.tarik', $item))->assertForbidden();
        $this->assertNull($item->refresh()->ditarik_pada);
    }

    public function test_awal_dan_akhir_jadwal_wita_berlaku_saat_dashboard_dibuka(): void
    {
        $karyawan = $this->buatKaryawan();
        $this->actingAs($this->buatAdmin(User::ROLE_HR), 'user')->post(route('panel.pengumuman.store'), [
            'judul' => 'Rapat koordinasi', 'pesan' => 'Silakan hadir di aula.',
            'mulai_pada' => '2026-12-14T09:00', 'selesai_pada' => '2026-12-14T10:00',
        ])->assertSessionDoesntHaveErrors();
        $item = Pengumuman::sole();
        $this->assertSame('Terjadwal', $item->statusTayang());
        $this->actingAs($karyawan, 'karyawan')->get(route('dashboard'))->assertOk()->assertDontSee('Rapat koordinasi');
        $this->travelTo(Carbon::parse('2026-12-14 09:00:00'));
        $this->assertSame('Tayang', $item->statusTayang());
        $this->get(route('dashboard'))->assertOk()->assertSee('Rapat koordinasi')->assertSee('09:00 WITA');
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00'));
        $this->assertSame('Berakhir', $item->statusTayang());
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Rapat koordinasi')->assertDontSee('dashboard-pengumuman');
        $this->get(route('panel.pengumuman.edit', $item))->assertSessionHas('galat');
    }

    public function test_ubah_dan_tarik_tidak_mengganti_pembuat_atau_menghidupkan_pesan_lama(): void
    {
        $pembuat = $this->buatAdmin(User::ROLE_HR);
        $admin = $this->buatAdmin();
        $lama = ['judul' => 'Agenda awal', 'pesan' => 'Uji satu'];
        $baru = ['judul' => 'Agenda baru', 'pesan' => 'Uji dua'];
        $this->actingAs($pembuat, 'user')->post(route('panel.pengumuman.store'), $lama);
        $item = Pengumuman::sole();
        $this->actingAs($admin, 'user')->get(route('panel.pengumuman.edit', $item))->assertOk()->assertSee('Agenda awal');
        $this->put(route('panel.pengumuman.update', $item), $baru)->assertSessionHas('sukses');
        $this->assertSame($pembuat->id, $item->refresh()->dibuat_oleh);
        $this->actingAs($this->buatKaryawan(), 'karyawan')->get(route('dashboard'))->assertSee('Agenda baru')->assertDontSee('Agenda awal');
        $this->actingAs($admin, 'user')->patch(route('panel.pengumuman.tarik', $item))->assertSessionHas('sukses');
        $this->put(route('panel.pengumuman.update', $item), $lama)->assertSessionHas('galat');
        $this->patch(route('panel.pengumuman.tarik', $item))->assertSessionHas('galat');
        $this->assertSame('Ditarik', $item->refresh()->statusTayang());
        $this->assertSame('Agenda baru', $item->judul);
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'pengumuman.ubah', 'user_id' => $admin->id]);
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'pengumuman.tarik', 'user_id' => $admin->id]);
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Agenda baru')->assertDontSee('Agenda awal');
    }

    public function test_isian_wajib_batas_panjang_dan_jadwal_divalidasi(): void
    {
        $this->actingAs($this->buatAdmin(), 'user');
        $url = route('panel.pengumuman.store');
        $this->post($url, ['pesan' => '   '])->assertSessionHasErrors(['judul', 'pesan']);
        $this->post($url, ['judul' => str_repeat('A', 121), 'pesan' => str_repeat('B', 2001)])
            ->assertSessionHasErrors(['judul', 'pesan']);
        $isi = ['judul' => 'Acara', 'pesan' => 'Keterangan'];
        $this->post($url, $isi + ['mulai_pada' => '2026-02-31T09:15'])->assertSessionHasErrors('mulai_pada');
        $this->post($url, $isi + ['selesai_pada' => '2026-12-14T08:30'])->assertSessionHasErrors('selesai_pada');
        $this->post($url, $isi + ['mulai_pada' => '2026-12-15T09:15', 'selesai_pada' => '2026-12-15T09:15'])
            ->assertSessionHasErrors('selesai_pada');
        $this->from(route('panel.pengumuman.create'))->post($url, ['judul' => ['a'], 'pesan' => 'Tetap tersimpan'])
            ->assertSessionHasErrors('judul');
        $this->get(route('panel.pengumuman.create'))->assertOk()->assertSee('Tetap tersimpan');
        $this->assertDatabaseCount('pengumuman', 0);
    }

    public function test_pesan_panjang_dan_markup_ditampilkan_sebagai_teks(): void
    {
        $judul = '<b>Info</b>';
        $pesan = "<script>alert(1)</script>\n".str_repeat('Informasi. ', 20).'Selesai.';
        $this->actingAs($this->buatAdmin(), 'user')->post(route('panel.pengumuman.store'), compact('judul', 'pesan'));
        $this->get(route('panel.pengumuman.index'))->assertOk()->assertSee($judul)->assertDontSee('<script>alert(1)</script>', false);
        $this->actingAs($this->buatKaryawan(), 'karyawan')->get(route('dashboard'))->assertOk()
            ->assertSee('Baca selengkapnya')->assertSee($judul)->assertSee($pesan)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_dashboard_tetap_dapat_dibuka_sebelum_migrasi(): void
    {
        $db = Schema::getConnection();
        if ($db->getDriverName() !== 'sqlite' || $db->getDatabaseName() !== ':memory:') {
            $this->markTestSkipped('Simulasi sebelum migrasi hanya dijalankan pada SQLite dalam memori.');
        }

        Schema::drop('pengumuman');
        $this->actingAs($this->buatKaryawan(), 'karyawan')->get(route('dashboard'))
            ->assertOk()->assertSee('Presensi hari ini')->assertDontSee('dashboard-pengumuman');
    }
}
