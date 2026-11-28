<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\User;
use App\Services\PengajuanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Support\MembuatData;
use Tests\TestCase;

class DireksiTugasLuarLemburTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private const DI_KANTOR = '-3.388050,114.635020';

    private const DI_LUAR = '-3.390500,114.635000'; // ± 278 m dari kantor

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(config('presensi.foto.disk'));
        Carbon::setTestNow('2026-11-16 08:00:00'); // Senin
        $this->siapkanMaster();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        \App\Models\Pengaturan::lupakan(); // cache pengaturan bersifat statis: jangan bocor ke test lain
        parent::tearDown();
    }

    private function kirim(string $lokasi, array $lebih = [])
    {
        return $this->postJson(route('presensi.store'), array_merge(['lokasi' => $lokasi, 'akurasi' => 10, 'foto' => $this->fotoDataUrl()], $lebih));
    }

    private function tugasLuarDisetujui(string $nik = '1001'): PengajuanIzin
    {
        $k = \App\Models\Karyawan::query()->findOrFail($nik);
        $p = app(PengajuanService::class)->ajukan($k, [
            'jenis' => 4, 'tgl_izin' => '2026-11-16', 'tgl_selesai' => '2026-11-16',
            'keterangan' => 'Kunjungan nasabah', 'lokasi_tugas' => 'Cabang Banjarmasin',
        ]);
        app(PengajuanService::class)->putuskan($p, StatusPengajuan::Disetujui, $this->buatAdmin(User::ROLE_DIREKSI));

        return $p;
    }

    // ------------------------------------------------------------ peran & persetujuan

    public function test_hanya_direksi_yang_bisa_memutuskan_lewat_http(): void
    {
        $k = $this->buatKaryawan();
        $p = app(PengajuanService::class)->ajukan($k, ['jenis' => 3, 'tgl_izin' => '2026-11-23', 'tgl_selesai' => '2026-11-23', 'keterangan' => 'Acara keluarga']);

        $this->actingAs($this->buatAdmin(User::ROLE_HR), 'user')
            ->post(route('panel.pengajuan.putuskan', $p), ['keputusan' => 'setuju'])->assertForbidden();
        $this->assertSame(StatusPengajuan::Menunggu, $p->fresh()->status_approved);

        $this->actingAs($this->buatAdmin(User::ROLE_DIREKSI), 'user')
            ->post(route('panel.pengajuan.putuskan', $p), ['keputusan' => 'setuju'])->assertSessionHas('sukses');
        $this->assertSame(StatusPengajuan::Disetujui, $p->fresh()->status_approved);
    }

    public function test_hr_dan_direksi_bisa_melihat_daftar_tetapi_direksi_tidak_membuka_data_master(): void
    {
        $hr = $this->buatAdmin(User::ROLE_HR);
        $this->actingAs($hr, 'user')->get(route('panel.pengajuan.index'))->assertOk();
        $this->actingAs($hr, 'user')->get(route('panel.lembur.index'))->assertOk();

        $direksi = $this->buatAdmin(User::ROLE_DIREKSI);
        $this->actingAs($direksi, 'user')->get(route('panel.dashboard'))->assertOk();
        $this->actingAs($direksi, 'user')->get(route('panel.pengajuan.index'))->assertOk();
        $this->actingAs($direksi, 'user')->get(route('panel.lembur.index'))->assertOk();
        $this->actingAs($direksi, 'user')->get(route('panel.karyawan.index'))->assertForbidden();
        $this->actingAs($direksi, 'user')->get(route('panel.pengguna.index'))->assertForbidden();
    }

    public function test_admin_dapat_mengelola_akun_panel(): void
    {
        $admin = $this->buatAdmin(User::ROLE_ADMIN);

        $this->actingAs($admin, 'user')->post(route('panel.pengguna.store'), [
            'name' => 'Pak Direktur', 'email' => 'direktur@uji.test', 'role' => 'direksi', 'password' => 'rahasia123',
        ])->assertRedirect(route('panel.pengguna.index'));
        $this->assertSame('direksi', User::query()->where('email', 'direktur@uji.test')->value('role'));

        // Admin terakhir tidak boleh dihapus
        $this->actingAs($admin, 'user')->delete(route('panel.pengguna.destroy', $admin))->assertSessionHas('galat');
        $this->assertDatabaseHas('users', ['email' => $admin->email]);
    }

    // ------------------------------------------------------------ tugas luar

    public function test_tugas_luar_disetujui_boleh_presensi_di_luar_radius(): void
    {
        $this->buatKaryawan();
        $this->tugasLuarDisetujui();
        $this->actingAs(\App\Models\Karyawan::query()->find('1001'), 'karyawan');

        Carbon::setTestNow('2026-11-16 08:30:00');
        $this->kirim(self::DI_LUAR)->assertOk()->assertJson(['ok' => true, 'jenis' => 'masuk']);

        $p = Presensi::query()->where('nik', '1001')->firstOrFail();
        $this->assertTrue($p->tugas_luar);
    }

    public function test_tanpa_tugas_luar_di_luar_radius_tetap_ditolak(): void
    {
        $this->actingAs($this->buatKaryawan(), 'karyawan');
        Carbon::setTestNow('2026-11-16 08:30:00');

        $this->kirim(self::DI_LUAR)->assertStatus(422)->assertJson(['kode' => 'radius']);
    }

    public function test_tugas_luar_yang_belum_disetujui_tidak_melewati_radius(): void
    {
        $k = $this->buatKaryawan();
        app(PengajuanService::class)->ajukan($k, [
            'jenis' => 4, 'tgl_izin' => '2026-11-16', 'tgl_selesai' => '2026-11-16',
            'keterangan' => 'Kunjungan nasabah', 'lokasi_tugas' => 'Cabang Banjarmasin',
        ]);
        $this->actingAs($k, 'karyawan');
        Carbon::setTestNow('2026-11-16 08:30:00');

        $this->kirim(self::DI_LUAR)->assertStatus(422)->assertJson(['kode' => 'radius']);
    }

    public function test_tugas_luar_tetap_wajib_presensi_bukan_dibebaskan(): void
    {
        $this->buatKaryawan();
        $this->tugasLuarDisetujui();
        $this->actingAs(\App\Models\Karyawan::query()->find('1001'), 'karyawan');

        // Presensi tidak diblokir dengan alasan "memiliki izin yang disetujui".
        Carbon::setTestNow('2026-11-16 08:30:00');
        $this->kirim(self::DI_LUAR)->assertOk();
    }

    // ------------------------------------------------------------ lembur

    private function masukLalu(string $jamPulang): void
    {
        $this->actingAs($this->buatKaryawan(), 'karyawan');
        Carbon::setTestNow('2026-11-16 08:50:00');
        $this->kirim(self::DI_KANTOR)->assertOk();
        Carbon::setTestNow($jamPulang);
    }

    public function test_pulang_sedikit_setelah_jam_kerja_bukan_lembur(): void
    {
        $this->masukLalu('2026-11-16 17:10:00'); // 10 menit < batas 30 menit

        $this->kirim(self::DI_KANTOR)->assertOk()->assertJson(['jenis' => 'pulang', 'lembur_menit' => 0]);
        $this->assertNull(Presensi::query()->first()->lembur_status);
    }

    public function test_pulang_lembur_wajib_keterangan(): void
    {
        $this->masukLalu('2026-11-16 18:30:00'); // 90 menit

        $this->kirim(self::DI_KANTOR)->assertStatus(422)->assertJson(['kode' => 'lembur']);
        $this->assertNull(Presensi::query()->first()->jam_out); // belum tercatat

        $this->kirim(self::DI_KANTOR, ['keterangan_lembur' => 'x'])->assertStatus(422)->assertJson(['kode' => 'lembur']);
    }

    public function test_pulang_lembur_dengan_keterangan_menunggu_persetujuan_direksi(): void
    {
        $this->masukLalu('2026-11-16 18:30:00');

        $this->kirim(self::DI_KANTOR, ['keterangan_lembur' => 'Menyelesaikan laporan akhir bulan'])
            ->assertOk()->assertJson(['jenis' => 'pulang', 'lembur_menit' => 90]);

        $p = Presensi::query()->firstOrFail();
        $this->assertSame(90, (int) $p->lembur_menit);
        $this->assertSame(StatusPengajuan::Menunggu, $p->lembur_status);
        $this->assertSame('Menyelesaikan laporan akhir bulan', $p->keterangan_lembur);

        // HR tidak bisa memutuskan, hanya mengetahui; Direksi memutuskan.
        $hr = $this->buatAdmin(User::ROLE_HR);
        $direksi = $this->buatAdmin(User::ROLE_DIREKSI);

        $this->actingAs($hr, 'user')->post(route('panel.lembur.putuskan', $p), ['keputusan' => 'setuju'])->assertForbidden();
        $this->actingAs($hr, 'user')->post(route('panel.lembur.ketahui', $p))->assertSessionHas('sukses');
        $this->assertNotNull($p->fresh()->lembur_diketahui_pada);

        $this->actingAs($direksi, 'user')->post(route('panel.lembur.putuskan', $p), ['keputusan' => 'setuju'])->assertSessionHas('sukses');
        $this->assertSame(StatusPengajuan::Disetujui, $p->fresh()->lembur_status);

        $this->actingAs($direksi, 'user')->post(route('panel.lembur.putuskan', $p), ['keputusan' => 'tolak', 'catatan' => 'x'])->assertSessionHas('galat');
        $this->actingAs($direksi, 'user')->post(route('panel.lembur.kembalikan', $p))->assertSessionHas('sukses');
        $this->assertSame(StatusPengajuan::Menunggu, $p->fresh()->lembur_status);
    }

    // ------------------------------------------------------------ pulang lebih awal

    public function test_pulang_sebelum_jam_wajib_alasan_dan_belum_tercatat_tanpa_alasan(): void
    {
        $this->masukLalu('2026-11-16 13:00:00'); // 240 menit sebelum 17:00

        $this->kirim(self::DI_KANTOR)->assertStatus(422)->assertJson(['kode' => 'pulang_cepat']);
        $this->assertNull(Presensi::query()->first()->jam_out);

        $this->kirim(self::DI_KANTOR, ['alasan_pulang_cepat' => 'x'])->assertStatus(422)->assertJson(['kode' => 'pulang_cepat']);
        $this->assertNull(Presensi::query()->first()->jam_out);
    }

    public function test_pulang_awal_dengan_alasan_tercatat_menunggu_dan_direksi_memutuskan(): void
    {
        $this->masukLalu('2026-11-16 13:00:00');

        $this->kirim(self::DI_KANTOR, ['alasan_pulang_cepat' => 'Anak sakit, dijemput dari sekolah'])
            ->assertOk()->assertJson(['jenis' => 'pulang', 'pulang_cepat_menit' => 240, 'lembur_menit' => 0]);

        $p = Presensi::query()->firstOrFail();
        $this->assertSame('13:00:00', $p->jam_out);
        $this->assertSame(StatusPengajuan::Menunggu, $p->pulang_cepat_status);
        $this->assertNull($p->lembur_status);

        $hr = $this->buatAdmin(User::ROLE_HR);
        $direksi = $this->buatAdmin(User::ROLE_DIREKSI);

        $this->actingAs($hr, 'user')->post(route('panel.pulang-cepat.putuskan', $p), ['keputusan' => 'setuju'])->assertForbidden();
        $this->actingAs($hr, 'user')->post(route('panel.pulang-cepat.ketahui', $p))->assertSessionHas('sukses');
        $this->assertNotNull($p->fresh()->pulang_cepat_diketahui_pada);

        $this->actingAs($direksi, 'user')->post(route('panel.pulang-cepat.putuskan', $p), ['keputusan' => 'setuju'])->assertSessionHas('sukses');
        $this->assertSame(StatusPengajuan::Disetujui, $p->fresh()->pulang_cepat_status);
    }

    public function test_pulang_awal_yang_disetujui_tidak_dihitung_pulang_cepat_di_rekap(): void
    {
        $this->masukLalu('2026-11-16 13:00:00');
        $this->kirim(self::DI_KANTOR, ['alasan_pulang_cepat' => 'Keperluan keluarga mendesak'])->assertOk();
        $p = Presensi::query()->firstOrFail();
        $k = \App\Models\Karyawan::query()->findOrFail('1001');
        $rekap = app(\App\Services\RekapService::class);
        $hari = Carbon::parse('2026-11-16')->startOfDay();

        $ambil = fn () => $rekap->baris($k, $rekap->muat(collect([$k]), $hari, $hari), $hari, $hari)->first();

        $this->assertTrue($ambil()['pulang_cepat']); // menunggu: tetap dihitung
        app(\App\Services\PulangCepatService::class)->putuskan($p->fresh(), StatusPengajuan::Disetujui, $this->buatAdmin(User::ROLE_DIREKSI));
        $this->assertFalse($ambil()['pulang_cepat']); // disetujui: tidak dihitung
    }

    // ------------------------------------------------------------ koreksi presensi oleh HR

    private function koreksi(array $o = [])
    {
        return $this->post(route('panel.koreksi.store'), array_merge([
            'nik' => '1001', 'tanggal' => '2026-11-13', 'jam_masuk' => '08:55', 'jam_pulang' => '17:00',
            'alasan' => 'HP karyawan rusak seharian',
        ], $o));
    }

    public function test_hr_membuat_presensi_baru_lewat_koreksi(): void
    {
        $this->buatKaryawan();
        $this->actingAs($this->buatAdmin(User::ROLE_HR), 'user');

        $this->koreksi()->assertRedirect(route('panel.koreksi.index'))->assertSessionHas('sukses');

        $p = Presensi::query()->where('nik', '1001')->where('tanggal_presensi', '2026-11-13')->firstOrFail();
        $this->assertSame('08:55:00', $p->jam_in);
        $this->assertSame('17:00:00', $p->jam_out);
        $this->assertTrue($p->dikoreksi());
        $this->assertSame('HP karyawan rusak seharian', $p->koreksi_alasan);
        $this->assertNull($p->koreksi_jam_in_asli);
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'presensi.koreksi']);
    }

    public function test_koreksi_menyimpan_jam_asli_hanya_pada_koreksi_pertama(): void
    {
        $this->buatKaryawan();
        Presensi::query()->create(['nik' => '1001', 'tanggal_presensi' => '2026-11-13', 'jam_in' => '09:30:00', 'kode_jam_kerja' => 'JK01']);
        $this->actingAs($this->buatAdmin(User::ROLE_HR), 'user');

        $this->koreksi(['jam_pulang' => ''])->assertSessionHas('sukses');
        $p = Presensi::query()->where('nik', '1001')->firstOrFail();
        $this->assertSame('08:55:00', $p->jam_in);
        $this->assertSame('09:30:00', $p->koreksi_jam_in_asli);

        $this->koreksi(['jam_masuk' => '08:40', 'jam_pulang' => '17:05'])->assertSessionHas('sukses');
        $p = $p->fresh();
        $this->assertSame('08:40:00', $p->jam_in);
        $this->assertSame('17:05:00', $p->jam_out);
        $this->assertSame('09:30:00', $p->koreksi_jam_in_asli); // tidak tertimpa
    }

    public function test_koreksi_ditolak_pada_kasus_yang_tidak_valid(): void
    {
        $this->buatKaryawan();
        $this->actingAs($this->buatAdmin(User::ROLE_HR), 'user');

        $this->koreksi(['tanggal' => '2026-11-17'])->assertSessionHas('galat');                  // masa depan
        $this->koreksi(['tanggal' => '2026-11-15'])->assertSessionHas('galat');                  // Minggu
        $this->koreksi(['tanggal' => '2026-09-01'])->assertSessionHas('galat');                  // lewat batas hari mundur
        $this->koreksi(['jam_masuk' => '17:00', 'jam_pulang' => '09:00'])->assertSessionHas('galat'); // pulang < masuk
        $this->koreksi(['jam_masuk' => '', 'jam_pulang' => '17:00'])->assertSessionHas('galat');       // belum ada presensi masuk
        $this->koreksi(['alasan' => 'singkat'])->assertSessionHasErrors('alasan');
        $this->assertDatabaseCount('presensi', 0);

        \App\Models\HariLibur::query()->create(['tanggal' => '2026-11-13', 'keterangan' => 'Libur uji']);
        $this->koreksi()->assertSessionHas('galat');
        $this->assertDatabaseCount('presensi', 0);
    }

    public function test_direksi_dan_karyawan_tidak_bisa_mengoreksi(): void
    {
        $this->buatKaryawan();

        $this->actingAs($this->buatAdmin(User::ROLE_DIREKSI), 'user');
        $this->koreksi()->assertForbidden();
        $this->get(route('panel.koreksi.index'))->assertForbidden();
        $this->assertDatabaseCount('presensi', 0);
    }

    // ------------------------------------------------------------ koreksi jam pulang vs pengajuan pulang awal / lembur

    private function presensiPulangAwal(StatusPengajuan $status): Presensi
    {
        return Presensi::query()->create([
            'nik' => '1001', 'tanggal_presensi' => '2026-11-13', 'jam_in' => '08:00:00', 'jam_out' => '13:00:00', 'kode_jam_kerja' => 'JK01',
            'pulang_cepat_menit' => 240, 'alasan_pulang_cepat' => 'Tidak sengaja menekan presensi pulang',
            'pulang_cepat_status' => $status->value,
            'pulang_cepat_catatan' => $status === StatusPengajuan::Ditolak ? 'Tidak ada keperluan mendadak' : null,
            'pulang_cepat_diputuskan_pada' => $status === StatusPengajuan::Menunggu ? null : now(),
            'pulang_cepat_diketahui_pada' => now(),
        ]);
    }

    public function test_jam_pulang_boleh_dikoreksi_bila_pengajuan_pulang_awal_ditolak(): void
    {
        $this->buatKaryawan();
        $this->presensiPulangAwal(StatusPengajuan::Ditolak);
        $this->actingAs($this->buatAdmin(User::ROLE_HR), 'user');

        $this->koreksi(['jam_masuk' => '', 'jam_pulang' => '17:00'])->assertSessionHas('sukses');

        $p = Presensi::query()->firstOrFail();
        $this->assertSame('17:00:00', $p->jam_out);
        $this->assertNull($p->pulang_cepat_status);              // pengajuan yang ditolak gugur
        $this->assertNull($p->pulang_cepat_menit);
        $this->assertNull($p->alasan_pulang_cepat);
        $this->assertFalse($p->adaPulangCepat());
        $this->assertSame('13:00:00', $p->koreksi_jam_out_asli); // jam asli tetap tersimpan
        $this->assertStringContainsString('dihapus', $p->koreksi_alasan); // jejak di alasan koreksi
    }

    public function test_jam_pulang_tidak_dapat_dikoreksi_selagi_pulang_awal_menunggu(): void
    {
        $this->buatKaryawan();
        $this->presensiPulangAwal(StatusPengajuan::Menunggu);
        $this->actingAs($this->buatAdmin(User::ROLE_HR), 'user');

        $this->koreksi(['jam_masuk' => '', 'jam_pulang' => '17:00'])->assertSessionHas('galat');
        $this->assertSame('13:00:00', Presensi::query()->first()->jam_out);
        $this->assertSame(StatusPengajuan::Menunggu, Presensi::query()->first()->pulang_cepat_status);
    }

    public function test_jam_pulang_tidak_dapat_dikoreksi_bila_pulang_awal_sudah_disetujui(): void
    {
        $this->buatKaryawan();
        $this->presensiPulangAwal(StatusPengajuan::Disetujui);
        $this->actingAs($this->buatAdmin(User::ROLE_HR), 'user');

        $this->koreksi(['jam_masuk' => '', 'jam_pulang' => '17:00'])->assertSessionHas('galat');
        $this->assertSame('13:00:00', Presensi::query()->first()->jam_out);
    }

    public function test_jam_masuk_tetap_bisa_dikoreksi_walau_pulang_awal_menunggu(): void
    {
        $this->buatKaryawan();
        $this->presensiPulangAwal(StatusPengajuan::Menunggu);
        $this->actingAs($this->buatAdmin(User::ROLE_HR), 'user');

        $this->koreksi(['jam_masuk' => '07:55', 'jam_pulang' => ''])->assertSessionHas('sukses');
        $p = Presensi::query()->firstOrFail();
        $this->assertSame('07:55:00', $p->jam_in);
        $this->assertSame(StatusPengajuan::Menunggu, $p->pulang_cepat_status); // tidak disentuh
    }

    // ------------------------------------------------------------ salah tekan: buka kembali presensi pulang

    private function pulangAwalHariIni(string $alasan = 'Tidak sengaja menekan tombol pulang'): Presensi
    {
        $this->masukLalu('2026-11-16 13:00:00');
        $this->kirim(self::DI_KANTOR, ['alasan_pulang_cepat' => $alasan])->assertOk();

        return Presensi::query()->firstOrFail();
    }

    public function test_tolak_dengan_buka_kembali_lalu_karyawan_presensi_pulang_lagi(): void
    {
        $p = $this->pulangAwalHariIni();
        $fotoSalah = $p->foto_out;
        $this->assertNotNull($fotoSalah);
        Storage::disk(config('presensi.foto.disk'))->assertExists($fotoSalah);

        $direksi = $this->buatAdmin(User::ROLE_DIREKSI);
        $this->actingAs($direksi, 'user')->post(route('panel.pulang-cepat.putuskan', $p), [
            'keputusan' => 'tolak', 'catatan' => 'Salah tekan, masih bekerja', 'buka_kembali' => 1,
        ])->assertSessionHas('sukses');

        $p = $p->fresh();
        $this->assertNull($p->jam_out);
        $this->assertNull($p->foto_out);
        $this->assertNull($p->pulang_cepat_status);   // pengajuan gugur
        $this->assertNull($p->pulang_cepat_menit);
        $this->assertSame('08:50:00', $p->jam_in);    // jam masuk tidak tersentuh
        $this->assertSame($direksi->id, (int) $p->pulang_dibuka_oleh);
        $this->assertSame('Salah tekan, masih bekerja', $p->pulang_dibuka_catatan);
        Storage::disk(config('presensi.foto.disk'))->assertMissing($fotoSalah); // foto yang salah ikut dihapus
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'pulang_cepat.buka_kembali']);

        // Karyawan melihat pemberitahuan di berandanya.
        $this->actingAs(\App\Models\Karyawan::query()->findOrFail('1001'), 'karyawan')
            ->get(route('dashboard'))->assertOk()->assertSee('Direksi membuka kembali presensi pulang Anda');

        // Lalu presensi pulang lagi pada waktu sebenarnya.
        Carbon::setTestNow('2026-11-16 17:10:00');
        $this->kirim(self::DI_KANTOR)->assertOk()->assertJson(['jenis' => 'pulang']);

        $p = $p->fresh();
        $this->assertSame('17:10:00', $p->jam_out);
        $this->assertNull($p->pulang_cepat_status);   // tidak lagi dihitung pulang cepat
        $this->assertSame('foto', $p->metode);
    }

    public function test_buka_kembali_ditolak_untuk_hari_sebelumnya(): void
    {
        $this->buatKaryawan();
        $p = Presensi::query()->create([
            'nik' => '1001', 'tanggal_presensi' => '2026-11-13', 'jam_in' => '08:00:00', 'jam_out' => '13:00:00', 'kode_jam_kerja' => 'JK01',
            'pulang_cepat_menit' => 240, 'alasan_pulang_cepat' => 'Keperluan keluarga', 'pulang_cepat_status' => StatusPengajuan::Menunggu->value,
        ]);

        $this->actingAs($this->buatAdmin(User::ROLE_DIREKSI), 'user')->post(route('panel.pulang-cepat.putuskan', $p), [
            'keputusan' => 'tolak', 'catatan' => 'Salah tekan', 'buka_kembali' => 1,
        ])->assertSessionHas('galat');

        $p = $p->fresh();
        $this->assertSame('13:00:00', $p->jam_out);                            // tidak berubah
        $this->assertSame(StatusPengajuan::Menunggu, $p->pulang_cepat_status);
        $this->assertNull($p->pulang_dibuka_pada);
    }

    public function test_tolak_biasa_tanpa_buka_kembali_tetap_mencatat_pulang_cepat(): void
    {
        $p = $this->pulangAwalHariIni('Keperluan keluarga');

        $this->actingAs($this->buatAdmin(User::ROLE_DIREKSI), 'user')->post(route('panel.pulang-cepat.putuskan', $p), [
            'keputusan' => 'tolak', 'catatan' => 'Tidak ada keperluan mendesak',
        ])->assertSessionHas('sukses');

        $p = $p->fresh();
        $this->assertSame('13:00:00', $p->jam_out);                         // jam pulang tetap tercatat
        $this->assertSame(StatusPengajuan::Ditolak, $p->pulang_cepat_status);
        $this->assertNull($p->pulang_dibuka_pada);
    }

    public function test_buka_kembali_diabaikan_saat_menyetujui(): void
    {
        $p = $this->pulangAwalHariIni('Keperluan keluarga');

        $this->actingAs($this->buatAdmin(User::ROLE_DIREKSI), 'user')->post(route('panel.pulang-cepat.putuskan', $p), [
            'keputusan' => 'setuju', 'buka_kembali' => 1,
        ])->assertSessionHas('sukses');

        $p = $p->fresh();
        $this->assertSame('13:00:00', $p->jam_out);
        $this->assertSame(StatusPengajuan::Disetujui, $p->pulang_cepat_status);
        $this->assertNull($p->pulang_dibuka_pada);
    }

    public function test_hr_tidak_dapat_membuka_kembali_presensi_pulang(): void
    {
        $p = $this->pulangAwalHariIni();

        $this->actingAs($this->buatAdmin(User::ROLE_HR), 'user')->post(route('panel.pulang-cepat.putuskan', $p), [
            'keputusan' => 'tolak', 'catatan' => 'Salah tekan', 'buka_kembali' => 1,
        ])->assertForbidden();
        $this->assertSame('13:00:00', $p->fresh()->jam_out);
    }

    public function test_metode_campuran_kembali_ke_metode_masuk_setelah_dibuka_kembali(): void
    {
        $this->buatKaryawan();
        $direksi = $this->buatAdmin(User::ROLE_DIREKSI);

        foreach ([['foto', 'masuk.jpg', 'foto'], ['qr', null, 'qr']] as $i => [$_, $fotoMasuk, $diharapkan]) {
            $p = Presensi::query()->create([
                'nik' => '1001', 'tanggal_presensi' => '2026-11-16', 'jam_in' => '08:50:00', 'jam_out' => '13:00:00', 'kode_jam_kerja' => 'JK01',
                'foto_in' => $fotoMasuk, 'metode' => 'campuran',
                'pulang_cepat_menit' => 240, 'alasan_pulang_cepat' => 'Keperluan keluarga', 'pulang_cepat_status' => StatusPengajuan::Menunggu->value,
            ]);

            $this->actingAs($direksi, 'user')->post(route('panel.pulang-cepat.putuskan', $p), [
                'keputusan' => 'tolak', 'catatan' => 'Salah tekan', 'buka_kembali' => 1,
            ])->assertSessionHas('sukses');

            $this->assertSame($diharapkan, $p->fresh()->metode);
            $p->delete(); // satu presensi per karyawan per hari
        }
    }

    // ------------------------------------------------------------ toleransi pulang lebih awal (bawaan 5 menit)

    public function test_pulang_dalam_toleransi_dianggap_normal_tanpa_alasan(): void
    {
        $this->masukLalu('2026-11-16 16:56:00'); // 4 menit sebelum 17:00

        $this->kirim(self::DI_KANTOR)->assertOk()->assertJson(['jenis' => 'pulang', 'pulang_cepat_menit' => 0]);

        $p = Presensi::query()->firstOrFail();
        $this->assertSame('16:56:00', $p->jam_out);
        $this->assertNull($p->pulang_cepat_status);   // tidak ada antrean Direksi
    }

    public function test_pulang_tepat_di_batas_toleransi_masih_normal(): void
    {
        $this->masukLalu('2026-11-16 16:55:00');

        $this->kirim(self::DI_KANTOR)->assertOk()->assertJson(['pulang_cepat_menit' => 0]);
        $this->assertNull(Presensi::query()->first()->pulang_cepat_status);
    }

    public function test_pulang_sedetik_melewati_toleransi_wajib_alasan(): void
    {
        $this->masukLalu('2026-11-16 16:54:59');

        $this->kirim(self::DI_KANTOR)->assertStatus(422)->assertJson(['kode' => 'pulang_cepat']);
        $this->assertNull(Presensi::query()->first()->jam_out); // belum tercatat
    }

    public function test_toleransi_dapat_diubah_di_pengaturan(): void
    {
        \App\Models\Pengaturan::simpan('pulang.toleransi_menit', 0);
        $this->masukLalu('2026-11-16 16:58:00');
        $this->kirim(self::DI_KANTOR)->assertStatus(422)->assertJson(['kode' => 'pulang_cepat']); // tanpa toleransi

        \App\Models\Pengaturan::simpan('pulang.toleransi_menit', 10);
        Carbon::setTestNow('2026-11-16 16:52:00');
        $this->kirim(self::DI_KANTOR)->assertOk()->assertJson(['pulang_cepat_menit' => 0]);        // 8 menit < 10
    }

    public function test_rekap_dan_kpi_tidak_menghitung_pulang_cepat_dalam_toleransi(): void
    {
        $k = $this->buatKaryawan();
        $rekap = app(\App\Services\RekapService::class);
        $hari = Carbon::parse('2026-11-13')->startOfDay();
        $ambil = fn () => $rekap->baris($k, $rekap->muat(collect([$k]), $hari, $hari), $hari, $hari)->first()['pulang_cepat'];

        $p = Presensi::query()->create(['nik' => '1001', 'tanggal_presensi' => '2026-11-13', 'jam_in' => '08:50:00', 'jam_out' => '16:56:00', 'kode_jam_kerja' => 'JK01']);
        $this->assertFalse($ambil(), '4 menit sebelum jam pulang masih dalam toleransi');

        $p->update(['jam_out' => '16:50:00']);
        $this->assertTrue($ambil(), '10 menit sebelum jam pulang melewati toleransi');
    }

    public function test_halaman_pengaturan_menampilkan_toleransi_pulang(): void
    {
        $this->actingAs($this->buatAdmin(User::ROLE_ADMIN), 'user')
            ->get(route('panel.pengaturan'))->assertOk()->assertSee('Toleransi pulang lebih awal');
    }
}
