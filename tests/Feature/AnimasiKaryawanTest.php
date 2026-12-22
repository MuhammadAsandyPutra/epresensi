<?php

namespace Tests\Feature;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\MembuatData;
use Tests\TestCase;

class AnimasiKaryawanTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_suasana_kantor_mengikuti_batas_waktu_wita(): void
    {
        $this->siapkanMaster();
        $this->actingAs($this->buatKaryawan(), 'karyawan');
        foreach (['04:59' => 3, '05:00' => 0, '11:00' => 1, '15:00' => 2, '19:00' => 3] as $jam => $fase) {
            $this->travelTo(Carbon::parse('2026-12-01 '.$jam, 'Asia/Makassar'));
            $this->get(route('dashboard'))->assertOk()
                ->assertSee('data-time="'.$fase.'"', false)
                ->assertSee('<time><span>'.$jam.'</span>', false)
                ->assertSee('Putar gedung kantor BPRS')
                ->assertDontSee('data-gerak', false)
                ->assertDontSee('Demo animasi');
        }
    }

    public function test_koridor_mengganti_sungai_tanpa_menghilangkan_konten_beranda(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 08:24', 'Asia/Makassar'));
        $this->siapkanMaster();
        $karyawan = $this->buatKaryawan();
        $this->actingAs($karyawan, 'karyawan')->get(route('dashboard'))->assertOk()
            ->assertSee('class="kantor-visual koridor-kantor"', false)
            ->assertSee('data-waktu="'.now()->timestamp.'"', false)
            ->assertSee('class="putar-kantor"', false)
            ->assertDontSee('river-world', false)
            ->assertDontSee('river-boat', false)
            ->assertSee($karyawan->nama_lengkap)
            ->assertSee('href="'.route('profil.edit').'" aria-label="Buka profil"', false)
            ->assertSee('alt="Foto profil"', false)
            ->assertSee($karyawan->jabatan.' · Operasional')
            ->assertDontSee('tanda-jeda')
            ->assertDontSee('tanda-putar')
            ->assertSee('aria-label="Keluar"', false)
            ->assertSee('id="absen-gps"', false)
            ->assertSee('data-dashboard-feed="ayat"', false)
            ->assertSee('data-dashboard-feed="berita"', false)
            ->assertSee('assets/js/kantor-3d.js')
            ->assertSee('assets/css/kantor-3d.css');
    }

    public function test_ringkasan_kosong_dan_saldo_habis(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 08:30'));
        $this->siapkanMaster();
        $karyawan = $this->buatKaryawan('1001', ['jatah_cuti' => 1]);
        PengajuanIzin::query()->create([
            'nik' => $karyawan->nik, 'tgl_izin' => '2026-12-15', 'tgl_selesai' => '2026-12-15',
            'status' => JenisPengajuan::Cuti, 'status_approved' => StatusPengajuan::Menunggu,
            'potong_cuti' => true, 'jumlah_hari' => 1, 'keterangan' => 'Cuti uji',
        ]);
        $this->actingAs($karyawan, 'karyawan')->get(route('dashboard'))->assertOk()
            ->assertSee('Hadir 0 hari, termasuk 0 hari terlambat.')
            ->assertSee('max="1" value="0"', false)
            ->assertDontSee('<circle pathLength="100"', false);
    }

    public function test_hari_terlambat_tidak_menambah_total_dua_kali(): void
    {
        $this->travelTo(Carbon::parse('2026-12-03 08:30'));
        $this->siapkanMaster();
        $karyawan = $this->buatKaryawan();
        foreach (['2026-12-01' => '08:50:00', '2026-12-02' => '09:12:00'] as $tanggal => $jam) {
            Presensi::query()->create([
                'nik' => $karyawan->nik, 'tanggal_presensi' => $tanggal,
                'jam_in' => $jam, 'jam_out' => '17:00:00',
                'kode_jam_kerja' => 'JK01', 'metode' => 'qr',
            ]);
        }
        $html = $this->actingAs($karyawan, 'karyawan')->get(route('dashboard'))->assertOk()
            ->assertSee('Hadir 2 hari, termasuk 1 hari terlambat.')
            ->getContent();
        $this->assertMatchesRegularExpression('~<strong>2</strong>\s*<span>hari tercatat</span>~', $html);
        $this->assertSame(2, substr_count($html, '<circle pathLength="100"'));
    }

    public function test_preferensi_dan_menu_aktif_tersedia_di_portal_karyawan(): void
    {
        $this->siapkanMaster();
        $this->actingAs($this->buatKaryawan(), 'karyawan');
        foreach (['dashboard', 'histori', 'izin.index', 'profil.edit'] as $rute) {
            $respons = $this->get(route($rute))->assertOk()
                ->assertSee('assets/js/gerak-karyawan.js')
                ->assertSee('assets/css/gerak-karyawan.css');
            $this->assertSame(1, substr_count($respons->getContent(), 'aria-current="page"'));
        }
        $respons->assertSee('Kurangi gerakan')->assertSee('type="checkbox" data-gerak', false);
    }
}
