<?php

namespace Tests\Feature;

use App\Enums\JenisPengajuan;
use App\Enums\StatusHarian;
use App\Enums\StatusPengajuan;
use App\Exceptions\AturanBisnisException;
use App\Models\HariLibur;
use App\Models\Karyawan;
use App\Models\LiburSabtu;
use App\Models\PengajuanIzin;
use App\Models\Pengaturan;
use App\Models\Presensi;
use App\Models\RotasiSabtu;
use App\Models\User;
use App\Services\JadwalService;
use App\Services\KpiService;
use App\Services\PengajuanService;
use App\Services\RekapService;
use App\Services\StreakService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Support\MembuatData;
use Tests\TestCase;

class LiburSabtuTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private const SABTU = '2026-12-19';
    private const FORM = [
        'nik' => '00001', 'tanggal' => self::SABTU, 'aksi' => 'tetapkan',
        'alasan_libur' => 'Konfirmasi internal kepala cabang.',
    ];

    private Karyawan $a;
    private Karyawan $b;
    private User $hr;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-22 09:30'));
        $this->siapkanMaster();
        $this->a = $this->buatKaryawan('00001', ['boleh_presensi_luar' => true]);
        $this->b = $this->buatKaryawan('00002');
        $this->hr = $this->buatAdmin(User::ROLE_HR);
        $this->actingAs($this->hr, 'user');
        RotasiSabtu::query()->insert([
            'mulai' => self::SABTU, 'kelompok_awal' => 'A', 'kode_jam_kerja' => 'JK01',
            'anggota' => json_encode(['00001' => 'A', '00002' => 'A']),
        ]);
    }

    private function kirim(array $ubah = [])
    {
        return $this->post(route('panel.koreksi.libur-sabtu'), array_replace(self::FORM, $ubah));
    }

    private function baris(Karyawan $k): array
    {
        $tanggal = Carbon::parse(self::SABTU);
        $rekap = app(RekapService::class);
        $ctx = $rekap->muat(collect([$this->a, $this->b]), $tanggal, $tanggal);

        return $rekap->baris($k, $ctx, $tanggal, $tanggal)->first();
    }

    public function test_libur_perorangan_menghapus_alpa_tanpa_mengubah_rotasi_kpi_karyawan_lain_dan_saldo(): void
    {
        foreach (['2026-12-18', '2026-12-21'] as $tgl) {
            Presensi::query()->create(['nik' => $this->a->nik, 'tanggal_presensi' => $tgl,
                'jam_in' => '08:45', 'jam_out' => '17:00', 'kode_jam_kerja' => 'JK01']);
        }
        $kpi = app(KpiService::class);
        $izin = app(PengajuanService::class);
        $jadwal = app(JadwalService::class);
        $streak = app(StreakService::class);
        $tanggal = Carbon::parse(self::SABTU);
        $saldo = $izin->sisaCuti($this->a, 2026);
        $this->assertSame(StatusHarian::Alpa, $this->baris($this->a)['status']);
        $this->assertSame(1, $streak->ringkasan($this->a)['kehadiran']);
        $this->assertSame(1, $izin->hitungHariKerja($this->a, $tanggal, $tanggal));
        $this->get(route('panel.koreksi.index', ['nik' => $this->a->nik, 'tanggal' => self::SABTU]))
            ->assertOk()->assertSee('Simpan libur Sabtu');

        $this->kirim()->assertSessionHas('sukses');
        $this->assertDatabaseCount('hari_libur', 0);
        $this->assertDatabaseCount('presensi', 2);
        $this->assertDatabaseCount('pengajuan_izin', 0);
        $this->assertSame(StatusHarian::Libur, $this->baris($this->a)['status']);
        $this->assertSame(StatusHarian::Alpa, $this->baris($this->b)['status']);
        $this->assertSame(0, $kpi->ringkas($this->a, collect([$this->baris($this->a)]))->alpa);
        $this->assertSame(1, $kpi->ringkas($this->b, collect([$this->baris($this->b)]))->alpa);
        $this->assertSame(2, $streak->ringkasan($this->a)['kehadiran']);
        $this->assertNull($jadwal->untukTanggal($this->a, $tanggal));
        $this->assertNull($jadwal->untukTanggal($this->a, Carbon::parse('2026-12-26')));
        $this->assertSame('JK01', $jadwal->untukTanggal($this->a, Carbon::parse('2027-01-02'))?->getKey());
        $this->assertSame(0, $izin->hitungHariKerja($this->a, $tanggal, $tanggal));
        $this->assertSame($saldo, $izin->sisaCuti($this->a, 2026));
        $this->get(route('panel.monitoring', ['tanggal' => self::SABTU]))
            ->assertOk()->assertViewHas('belum', fn ($rows) => $rows->pluck('karyawan.nik')->all() === ['00002']);
        $this->actingAs($this->a, 'karyawan')->get(route('histori'))
            ->assertOk()->assertSee('Libur Sabtu perorangan')->assertDontSee(self::FORM['alasan_libur']);
    }

    public function test_batal_kembali_ke_jadwal_dan_simpan_jejak_audit(): void
    {
        $this->kirim()->assertSessionHas('sukses');
        $this->kirim()->assertSessionHas('galat');
        $id = LiburSabtu::query()->sole()->id;
        $this->get(route('panel.koreksi.index', ['nik' => '00001', 'tanggal' => self::SABTU]))
            ->assertOk()->assertSee('Batalkan libur Sabtu')->assertDontSee('name="jam_masuk"', false);
        $this->post(route('panel.koreksi.store'), ['nik' => '00001', 'tanggal' => self::SABTU,
            'jam_masuk' => '08:45', 'alasan' => 'Percobaan koreksi jam'])->assertSessionHas('galat');
        $admin = $this->buatAdmin();
        $this->actingAs($admin, 'user');
        $batal = ['aksi' => 'batal', 'id_batal' => $id, 'alasan_libur' => 'Salah memilih tanggal.'];
        $this->kirim($batal)->assertSessionHas('sukses');
        $this->assertSame(StatusHarian::Alpa, $this->baris($this->a)['status']);
        $this->assertDatabaseHas('libur_sabtu_karyawan', ['aktif' => null, 'dibuat_oleh' => $this->hr->id, 'dibatalkan_oleh' => $admin->id]);
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'presensi.libur_sabtu', 'user_id' => $this->hr->id]);
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'presensi.libur_sabtu.batal', 'user_id' => $admin->id]);
        $this->kirim()->assertSessionHas('sukses');
        $this->kirim($batal)->assertSessionHas('galat');
        $this->assertSame(1, LiburSabtu::query()->aktif()->count());
    }

    public function test_hanya_admin_hr_sabtu_terjadwal_dalam_batas_koreksi(): void
    {
        $this->kirim(['alasan_libur' => 'singkat'])->assertSessionHasErrors('alasan_libur');
        $this->kirim(['tanggal' => '2026-12-18'])->assertSessionHas('galat');
        $this->kirim(['tanggal' => '2026-12-12'])->assertSessionHas('galat');
        $this->get(route('panel.koreksi.index', ['nik' => '00001', 'tanggal' => '2026-12-12']))
            ->assertOk()->assertSee('Tidak ada jadwal kerja')->assertDontSee('name="jam_masuk"', false);
        $this->kirim(['tanggal' => '2026-12-26'])->assertSessionHas('galat');
        Pengaturan::simpan('koreksi.maks_hari_mundur', 2);
        $this->kirim()->assertSessionHas('galat');
        Pengaturan::simpan('koreksi.maks_hari_mundur', 31);
        HariLibur::query()->create(['tanggal' => self::SABTU, 'keterangan' => 'Libur umum']);
        $this->kirim()->assertSessionHas('galat');
        $this->actingAs($this->buatAdmin(User::ROLE_DIREKSI), 'user');
        $this->kirim()->assertForbidden();
        $this->assertDatabaseCount('libur_sabtu_karyawan', 0);
    }

    public function test_tolak_presensi_dan_pengajuan_aktif(): void
    {
        $data = ['nik' => '00001', 'tgl_izin' => '2026-12-18', 'tgl_selesai' => '2026-12-21',
            'keterangan' => 'Cuti uji', 'jumlah_hari' => 3, 'potong_cuti' => true,
            'status' => JenisPengajuan::Cuti, 'status_approved' => StatusPengajuan::Menunggu];
        $cuti = PengajuanIzin::query()->create($data);
        $this->kirim()->assertSessionHas('galat');
        $cuti->update(['status_approved' => StatusPengajuan::Disetujui]);
        $this->kirim()->assertSessionHas('galat');
        $cuti->update(['status_approved' => StatusPengajuan::Ditolak]);
        $this->post(route('panel.koreksi.store'), ['nik' => '00001', 'tanggal' => self::SABTU,
            'jam_masuk' => '08:45', 'alasan' => 'Lupa melakukan presensi'])->assertSessionHas('sukses');
        $this->kirim()->assertSessionHas('galat');
        $this->assertDatabaseCount('libur_sabtu_karyawan', 0);
        $this->assertDatabaseCount('presensi', 1);
    }

    public function test_pengajuan_lama_tidak_dibuka_kembali_dengan_durasi_cuti_yang_salah(): void
    {
        $cuti = PengajuanIzin::query()->create([
            'nik' => '00001', 'tgl_izin' => '2026-12-18', 'tgl_selesai' => '2026-12-21',
            'keterangan' => 'Cuti uji', 'jumlah_hari' => 3, 'potong_cuti' => true,
            'status' => JenisPengajuan::Cuti, 'status_approved' => StatusPengajuan::Ditolak,
        ]);
        $this->kirim()->assertSessionHas('sukses');
        $service = app(PengajuanService::class);
        $this->assertSame(2, $service->hitungHariKerja($this->a, $cuti->tgl_izin, $cuti->tanggalAkhir()));
        $this->expectException(AturanBisnisException::class);
        $this->expectExceptionMessage('Jumlah hari kerja berubah');
        $service->kembalikanKeMenunggu($cuti);
    }

    public function test_hari_ini_tertahan_dan_presensi_baru_setelah_libur(): void
    {
        $this->travelTo(Carbon::parse('2026-12-19 08:30'));
        Storage::fake(config('presensi.foto.disk'));
        $this->actingAs($this->a, 'karyawan');
        $this->postJson(route('presensi.store'), [
            'lokasi' => '-3.390500,114.635000', 'akurasi' => 10, 'foto' => $this->fotoDataUrl(),
            'alasan_luar_kantor' => 'Kunjungan ke nasabah',
        ])->assertOk()->assertJsonPath('ditahan', true);
        $this->kirim()->assertSessionHas('galat');
        $this->kirim(['nik' => $this->b->nik])->assertSessionHas('sukses');
        $this->actingAs($this->b, 'karyawan')->get(route('dashboard'))->assertOk()->assertSee('data-libur="1"', false);
        $this->postJson(route('presensi.gps'), ['lokasi' => '-3.388050,114.635020', 'akurasi' => 10,
            'jenis' => 'masuk', 'tanggal' => self::SABTU])->assertUnprocessable()->assertJsonPath('kode', 'jadwal');
    }
}
