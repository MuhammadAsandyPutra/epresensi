<?php

namespace App\Services;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Exceptions\AturanBisnisException;
use App\Models\HariLibur;
use App\Models\Karyawan;
use App\Models\LiburSabtu;
use App\Models\LogAktivitas;
use App\Models\PengajuanIzin;
use App\Models\Pengaturan;
use App\Models\Presensi;
use App\Models\PresensiTahan;
use App\Models\RotasiSabtu;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Aturan pengajuan izin, sakit, dan cuti beserta alur persetujuannya. */
class PengajuanService
{
    /** Keterangan minimal (karakter) agar izin/sakit dianggap berdokumen, selain lampiran surat. */
    private const KETERANGAN_MIN = 5;

    /** Berapa tahun ke belakang luapan (pinjaman) cuti dihitung; sekaligus pagar agar perhitungan tidak berulang tanpa batas. */
    private const TAHUN_MUNDUR = 5;

    public function __construct(private JadwalService $jadwal) {}

    /**
     * Aturan saldo: izin/sakit TANPA kuota bulanan. Izin/sakit dengan keterangan DAN surat (lampiran) tidak memotong
     * cuti; selain itu memotong jatah cuti tahunan, sama seperti cuti. Bila sisa tahun ini tidak cukup, kekurangannya
     * dipinjam dari jatah tahun berikutnya (paling banyak sebesar sisa jatah tahun itu). Tugas luar tidak memotong.
     *
     * @param  array{jenis: int|string, tgl_izin: string, tgl_selesai?: string|null, keterangan?: string|null, lokasi_tugas?: string|null}  $data
     *
     * @throws AturanBisnisException
     */
    public function ajukan(Karyawan $karyawan, array $data, ?UploadedFile $lampiran = null, ?User $admin = null): PengajuanIzin
    {
        $path = null;
        try {
            return DB::transaction(function () use ($karyawan, $data, $lampiran, $admin, &$path) {
                // Antrekan input panel dan portal untuk NIK yang sama sebelum membaca saldo.
                $k = Karyawan::query()->lockForUpdate()->findOrFail($karyawan->nik);
                $r = $this->pratinjau($k, $data, $lampiran, admin: $admin);
                if ($lampiran) {
                    $path = $lampiran->store('lampiran/'.$r['tahun'], config('presensi.foto.disk'));
                    if (! $path) {
                        throw new AturanBisnisException('Lampiran gagal disimpan. Silakan unggah kembali.');
                    }
                }
                if ($admin) {
                    $r['keterangan'] = 'Dicatat oleh admin · '.$r['keterangan'];
                }
                $p = $this->simpan($k, $r, $path);
                if ($admin) {
                    LogAktivitas::catat('cuti.input', "#{$p->id} · {$k->nik} · {$r['jenis_label']} · {$r['mulai']} s.d. {$r['selesai']} · {$r['hari']} hari kerja");
                }

                return $p;
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk(config('presensi.foto.disk'))->delete($path);
            }
            throw $e;
        }
    }

    private function simpan(Karyawan $karyawan, array $r, ?string $path): PengajuanIzin
    {
        return PengajuanIzin::query()->create([
            'nik' => $karyawan->nik,
            'tgl_izin' => $r['mulai'],
            'tgl_selesai' => $r['selesai'],
            'status' => $r['jenis'],
            'keterangan' => $r['keterangan'] !== '' ? $r['keterangan'] : null,
            'status_approved' => StatusPengajuan::Menunggu->value,
            'jumlah_hari' => $r['hari'],
            'lokasi_tugas' => $r['lokasi_tugas'],
            'potong_cuti' => $r['potong_cuti'],
            'hari_pinjam' => $r['pinjam'],
            'lampiran' => $path,
        ]);
    }

    /** Validasi dan kalkulasi yang sama untuk pratinjau dan penyimpanan, tanpa menulis data. */
    public function pratinjau(Karyawan $karyawan, array $data, ?UploadedFile $lampiran = null, ?int $kecuali = null, ?User $admin = null): array
    {
        $jenis = JenisPengajuan::from((int) $data['jenis']);
        if ($admin) {
            if (! $admin->isAdmin() || ($jenis !== JenisPengajuan::Cuti && ! $jenis->cutiKhusus())) {
                throw new AturanBisnisException('Input melalui panel hanya untuk cuti oleh admin.');
            }
            if (! $karyawan->aktif) {
                throw new AturanBisnisException('Pilih karyawan yang masih aktif.');
            }
        }
        $mulai = Carbon::parse($data['tgl_izin'])->startOfDay();
        $selesai = ! empty($data['tgl_selesai']) ? Carbon::parse($data['tgl_selesai'])->startOfDay() : $mulai->copy();
        $hariIni = now()->startOfDay();

        if ($jenis === JenisPengajuan::Melahirkan) {
            // Hari sebelum tanggal yang sama tiga bulan kemudian. Jika tanggal itu
            // tidak ada, gunakan hari terakhir bulan tujuan.
            $selesai = $this->akhirPeriode($mulai, 3);
            if (PengajuanIzin::query()->where('nik', $karyawan->nik)->berlaku()
                ->whereIn('status', [5, 6])->whereDate('tgl_selesai', $mulai->copy()->subDay())->exists()) {
                throw new AturanBisnisException('Untuk melanjutkan cuti melahirkan, pilih Perpanjangan Cuti Melahirkan.');
            }
        } elseif ($jenis === JenisPengajuan::PerpanjanganMelahirkan) {
            if (empty($data['tgl_selesai']) || ! $lampiran) {
                throw new AturanBisnisException('Isi tanggal selesai dan lampirkan surat dokter untuk perpanjangan.');
            }
            $this->validasiPerpanjangan($karyawan->nik, $mulai, $selesai);
        }

        if ($selesai->lt($mulai)) {
            throw new AturanBisnisException('Tanggal selesai tidak boleh sebelum tanggal mulai.');
        }

        // Batas rentang: hitungHariKerja() melangkah per hari, jadi rentang yang tidak masuk akal
        // (mis. salah ketik tahun 2926) ditolak di sini sebelum menghabiskan waktu/memori.
        $maksRentang = (int) config('presensi.izin.maks_rentang_hari');
        if ((int) abs($mulai->diffInDays($selesai)) > $maksRentang) {
            throw new AturanBisnisException("Rentang tanggal terlalu panjang (maksimal {$maksRentang} hari). Periksa kembali tanggal selesai.");
        }

        if ($jenis === JenisPengajuan::Sakit) {
            $mundur = (int) Pengaturan::ambil('izin.sakit_mundur_hari');
            if ($mulai->lt($hariIni->copy()->subDays($mundur))) {
                throw new AturanBisnisException("Pengajuan sakit hanya dapat dibuat mundur maksimal {$mundur} hari.");
            }
        } elseif ($admin === null && $kecuali === null && $mulai->lt($hariIni)) {
            throw new AturanBisnisException('Tanggal pengajuan tidak boleh sebelum hari ini.');
        }

        $hari = $this->hitungHariKerja($karyawan, $mulai, $selesai);
        if ($hari < 1 && ! $jenis->maternitas()) {
            throw new AturanBisnisException('Rentang tanggal tersebut tidak mengandung hari kerja sesuai jadwal.');
        }

        if ($jenis === JenisPengajuan::Menikah) {
            $batas = (int) config('presensi.izin.menikah_maks_hari');
            if ($hari > $batas) {
                throw new AturanBisnisException("Cuti menikah maksimal {$batas} hari kerja per pengajuan. Sesuaikan tanggal selesai.");
            }
        }

        $bentrok = PengajuanIzin::query()->where('nik', $karyawan->nik)->berlaku()
            ->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali))
            ->berimpitDengan($mulai->toDateString(), $selesai->toDateString())->exists();
        if ($bentrok) {
            throw new AturanBisnisException('Sudah ada pengajuan lain pada tanggal tersebut.');
        }

        if ($admin || $kecuali !== null) {
            $this->pastikanTanpaPresensi($karyawan->nik, $mulai->toDateString(), $selesai->toDateString());
        }

        $keterangan = trim((string) ($data['keterangan'] ?? ''));
        $potongCuti = $this->memotongCuti($jenis, $keterangan, $lampiran);
        $pinjam = 0;
        if ($potongCuti) {
            if ($mulai->year !== $selesai->year) {
                throw new AturanBisnisException('Pengajuan yang memotong cuti tidak boleh lintas tahun; ajukan terpisah per tahun.');
            }
            $pinjam = $this->periksaSaldo($karyawan, $mulai->year, $hari, $jenis, $kecuali);
        }

        $lokasiTugas = null;
        if ($jenis === JenisPengajuan::TugasLuar) {
            $lokasiTugas = trim((string) ($data['lokasi_tugas'] ?? ''));
            if ($lokasiTugas === '') {
                throw new AturanBisnisException('Tujuan/lokasi tugas luar wajib diisi.');
            }
        }

        $saldo = $this->rincianCuti($karyawan, $mulai->year, $kecuali);
        $saldoDepan = $this->rincianCuti($karyawan, $mulai->year + 1, $kecuali);

        return [
            'hari_kalender' => (int) $mulai->diffInDays($selesai) + 1,
            'jenis' => $jenis->value, 'jenis_label' => $jenis->label(),
            'mulai' => $mulai->toDateString(), 'selesai' => $selesai->toDateString(),
            'tahun' => $mulai->year, 'hari' => $hari, 'keterangan' => $keterangan,
            'lokasi_tugas' => $lokasiTugas !== null ? mb_substr($lokasiTugas, 0, 150) : null,
            'potong_cuti' => $potongCuti, 'pinjam' => $pinjam, 'lampiran' => $lampiran !== null,
            'sisa' => max(0, $saldo['sisa']),
            'sisa_setelah' => max(0, $saldo['sisa'] - ($potongCuti ? $hari : 0)),
            'sisa_depan' => max(0, $saldoDepan['sisa']),
        ];
    }

    private function pastikanTanpaPresensi(string $nik, string $mulai, string $selesai): void
    {
        $periode = [$mulai, $selesai];
        if (Presensi::where('nik', $nik)->whereBetween('tanggal_presensi', $periode)->exists()
            || PresensiTahan::menunggu()->where('nik', $nik)->whereBetween('tanggal_presensi', $periode)->exists()) {
            throw new AturanBisnisException('Tanggal cuti bertabrakan dengan presensi karyawan. Periksa juga presensi luar kantor yang masih menunggu.');
        }
    }

    private function akhirPeriode(Carbon $mulai, int $bulan): Carbon
    {
        $batas = $mulai->copy()->addMonthsNoOverflow($bulan);

        return $batas->day === $mulai->day ? $batas->subDay() : $batas;
    }

    private function validasiPerpanjangan(string $nik, Carbon $mulai, Carbon $selesai): void
    {
        $sebelum = $mulai->copy()->subDay();
        do {
            $p = PengajuanIzin::query()->where('nik', $nik)
                ->where('status_approved', StatusPengajuan::Disetujui->value)
                ->whereIn('status', [5, 6])->whereDate('tgl_selesai', $sebelum)->first();
            if (! $p || $p->tgl_izin->gt($sebelum)) {
                throw new AturanBisnisException('Perpanjangan harus dimulai sehari setelah cuti melahirkan yang sudah disetujui berakhir.');
            }
            $sebelum = $p->tgl_izin->copy()->subDay();
        } while ($p->jenis() === JenisPengajuan::PerpanjanganMelahirkan);

        $batas = $this->akhirPeriode($p->tgl_izin, 6);
        if ($selesai->gt($batas)) {
            throw new AturanBisnisException('Batas akhir perpanjangan adalah '.$batas->format('d-m-Y').' (enam bulan sejak mulai cuti).');
        }
    }

    /** Jumlah hari kerja KARYAWAN tsb dalam rentang (sesuai jadwal, tanpa hari libur). */
    public function hitungHariKerja(Karyawan $karyawan, CarbonInterface $mulai, CarbonInterface $selesai): int
    {
        $peta = $this->jadwal->petaUntuk($karyawan);
        $libur = HariLibur::query()->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])
            ->get()->map(fn ($h) => $h->tanggal->toDateString())->all();

        $liburSabtu = LiburSabtu::query()->aktif()->where('nik', $karyawan->nik)
            ->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])
            ->pluck('tanggal')->flip();
        $rotasi = RotasiSabtu::untukRentang($mulai, $selesai);
        $jumlah = 0;
        for ($tgl = $mulai->copy(); $tgl->lte($selesai); $tgl->addDay()) {
            if (! $liburSabtu->has($tgl->toDateString()) && ! in_array($tgl->toDateString(), $libur, true)
                && JadwalService::kodePada($karyawan->nik, $tgl, $peta, $rotasi) !== null) {
                $jumlah++;
            }
        }

        return $jumlah;
    }

    /**
     * Apakah pengajuan ini memotong jatah cuti tahunan? Cuti: ya. Tugas luar: tidak. Izin/sakit: bebas potong
     * HANYA bila ada keterangan memadai DAN surat/lampiran; selain itu memotong.
     */
    private function memotongCuti(JenisPengajuan $jenis, string $keterangan, ?UploadedFile $lampiran): bool
    {
        return match ($jenis) {
            JenisPengajuan::Cuti => true,
            JenisPengajuan::TugasLuar, JenisPengajuan::Melahirkan, JenisPengajuan::PerpanjanganMelahirkan, JenisPengajuan::Menikah => false,
            JenisPengajuan::Izin, JenisPengajuan::Sakit => ! ($lampiran !== null && mb_strlen($keterangan) >= self::KETERANGAN_MIN),
        };
    }

    /**
     * Pastikan saldo cukup untuk $hari hari yang memotong cuti pada $tahun. Yang melebihi sisa tahun ini
     * dipinjam dari jatah tahun berikutnya, paling banyak sebesar sisa jatah tahun itu. Mengembalikan
     * jumlah hari yang dipinjam (0 bila cukup).
     *
     * @throws AturanBisnisException
     */
    private function periksaSaldo(Karyawan $karyawan, int $tahun, int $hari, JenisPengajuan $jenis, ?int $kecuali): int
    {
        $r = $this->rincianCuti($karyawan, $tahun, $kecuali);
        $sisa = max(0, $r['sisa']);
        if ($hari <= $sisa) {
            return 0;
        }

        // Tambahan luapan ke tahun berikutnya akibat pengajuan ini (memperhitungkan luapan yang sudah ada).
        $pinjam = max(0, $r['terpakai'] + $hari - $r['jatah']) - max(0, $r['terpakai'] - $r['jatah']);
        $sisaDepan = max(0, $this->rincianCuti($karyawan, $tahun + 1, $kecuali)['sisa']);
        if ($pinjam <= $sisaDepan) {
            return $pinjam;
        }

        $depan = $tahun + 1;
        if ($jenis === JenisPengajuan::Cuti) {
            throw new AturanBisnisException(
                "Sisa cuti {$tahun} Anda {$sisa} hari, pengajuan ini {$hari} hari kerja. Kekurangan {$pinjam} hari akan dipotong dari jatah {$depan}, tetapi jatah {$depan} hanya tersisa {$sisaDepan} hari."
            );
        }

        throw new AturanBisnisException(
            "Tanpa surat dan keterangan, {$hari} hari izin/sakit ini memotong cuti tahunan, tetapi saldo tidak cukup (sisa {$sisa} hari, jatah {$depan} tersisa {$sisaDepan} hari). Lampirkan surat (mis. surat dokter) beserta keterangan agar tidak memotong cuti."
        );
    }

    /**
     * Rincian saldo cuti pada $tahun. Luapan = hari yang melebihi jatah tahun sebelumnya (dipinjam dari
     * tahun ini). Hanya pengajuan yang memotong cuti dan berstatus menunggu/disetujui yang dihitung.
     *
     * @return array{jatah: int, sendiri: int, luapan: int, terpakai: int, sisa: int}  sisa dapat negatif pada data lama
     */
    public function rincianCuti(Karyawan $karyawan, int $tahun, ?int $kecuali = null): array
    {
        $jatah = $karyawan->jatahCutiTahunan();
        $awal = $tahun - self::TAHUN_MUNDUR;

        // Satu query; batas atas "< 1 Jan tahun berikutnya" agar benar baik untuk kolom DATE maupun DATETIME.
        $perTahun = [];
        PengajuanIzin::query()->where('nik', $karyawan->nik)->berlaku()
            ->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali))->where('potong_cuti', true)
            ->where('tgl_izin', '>=', $awal.'-01-01')->where('tgl_izin', '<', ($tahun + 1).'-01-01')
            ->get(['tgl_izin', 'jumlah_hari'])
            ->each(function (PengajuanIzin $p) use (&$perTahun) {
                $th = Carbon::parse($p->tgl_izin)->year;
                $perTahun[$th] = ($perTahun[$th] ?? 0) + (int) $p->jumlah_hari;
            });

        // Luapan bergulir dari tahun ke tahun; loop selalu berhenti (maksimal TAHUN_MUNDUR putaran).
        $luapan = 0;
        for ($th = $awal; $th < $tahun; $th++) {
            $luapan = max(0, ($perTahun[$th] ?? 0) + $luapan - $jatah);
        }

        $sendiri = $perTahun[$tahun] ?? 0;
        $terpakai = $sendiri + $luapan;

        return ['jatah' => $jatah, 'sendiri' => $sendiri, 'luapan' => $luapan, 'terpakai' => $terpakai, 'sisa' => $jatah - $terpakai];
    }

    /** Sisa cuti tahun ini yang masih bisa dipakai tanpa meminjam (tidak pernah negatif). */
    public function sisaCuti(Karyawan $karyawan, int $tahun): int
    {
        return max(0, $this->rincianCuti($karyawan, $tahun)['sisa']);
    }

    /** Karyawan membatalkan pengajuannya sendiri (hanya selagi menunggu). */
    public function batal(Karyawan $karyawan, PengajuanIzin $pengajuan): void
    {
        if ($pengajuan->nik !== $karyawan->nik) {
            throw new AturanBisnisException('Pengajuan tidak ditemukan.');
        }
        if ($pengajuan->status_approved !== StatusPengajuan::Menunggu) {
            throw new AturanBisnisException('Hanya pengajuan yang masih menunggu yang dapat dibatalkan.');
        }
        $pengajuan->update(['status_approved' => StatusPengajuan::Dibatalkan->value]);
    }

    /** Direksi menyetujui/menolak pengajuan yang menunggu. */
    public function putuskan(PengajuanIzin $pengajuan, StatusPengajuan $keputusan, User $user, ?string $catatan = null): void
    {
        if (! $user->bolehMemutuskan()) {
            throw new AturanBisnisException('Hanya Direksi yang dapat menyetujui atau menolak pengajuan.');
        }
        if (! in_array($keputusan, [StatusPengajuan::Disetujui, StatusPengajuan::Ditolak], true)) {
            throw new AturanBisnisException('Keputusan tidak valid.');
        }
        if ($pengajuan->status_approved !== StatusPengajuan::Menunggu) {
            throw new AturanBisnisException('Pengajuan ini sudah diputuskan. Kembalikan ke "Menunggu" bila ingin mengubahnya.');
        }

        // Presensi bisa masuk sesudah pengajuan, sebelum keputusan Direksi.
        if ($keputusan === StatusPengajuan::Disetujui && ($pengajuan->jenis() === JenisPengajuan::Cuti || $pengajuan->jenis()->cutiKhusus())) {
            $this->pastikanTanpaPresensi($pengajuan->nik, $pengajuan->tgl_izin->toDateString(), $pengajuan->tanggalAkhir()->toDateString());
        }

        if ($keputusan === StatusPengajuan::Disetujui && $pengajuan->jenis() === JenisPengajuan::PerpanjanganMelahirkan) {
            $this->validasiPerpanjangan($pengajuan->nik, $pengajuan->tgl_izin, $pengajuan->tanggalAkhir());
        }

        $pengajuan->update([
            'status_approved' => $keputusan->value,
            'catatan_hr' => $catatan,
            'diputuskan_oleh' => $user->getKey(),
            'diputuskan_pada' => now(),
            'notifikasi_dibaca_pada' => null,
        ]);
        if ($keputusan === StatusPengajuan::Disetujui) {
            app(PushKaryawan::class)->disetujui($pengajuan->nik, '');
        }
    }

    /** HR/Admin menandai bahwa pengajuan ini sudah diketahui (pemberitahuan, bukan persetujuan). */
    public function tandaiDiketahuiHr(PengajuanIzin $pengajuan, User $user): void
    {
        if (! $user->penerimaInfo()) {
            throw new AturanBisnisException('Hanya HR atau Admin yang dapat menandai pengajuan sebagai diketahui.');
        }
        if ($pengajuan->sudahDiketahuiHr()) {
            return;
        }

        $pengajuan->update(['diketahui_hr_oleh' => $user->getKey(), 'diketahui_hr_pada' => now()]);
    }

    /** Direksi membatalkan keputusan sebelumnya (kembali ke Menunggu). */
    public function kembalikanKeMenunggu(PengajuanIzin $pengajuan): void
    {
        if (! in_array($pengajuan->status_approved, [StatusPengajuan::Disetujui, StatusPengajuan::Ditolak], true)) {
            throw new AturanBisnisException('Hanya pengajuan yang sudah diputuskan yang dapat dikembalikan.');
        }

        // Sebelum membuka kembali pengajuan lama, pastikan durasi tersimpan masih benar.
        if ($pengajuan->status_approved === StatusPengajuan::Ditolak
            && LiburSabtu::query()->where('nik', $pengajuan->nik)
                ->whereBetween('tanggal', [$pengajuan->tgl_izin->toDateString(), $pengajuan->tanggalAkhir()->toDateString()])->exists()
            && (int) $pengajuan->jumlah_hari !== $this->hitungHariKerja($pengajuan->karyawan, $pengajuan->tgl_izin, $pengajuan->tanggalAkhir())) {
            throw new AturanBisnisException('Jumlah hari kerja berubah akibat koreksi libur Sabtu. Buat pengajuan baru agar durasinya sesuai.');
        }

        if ($pengajuan->jenis()->maternitas() && PengajuanIzin::query()->where('nik', $pengajuan->nik)
            ->berlaku()->where('status', JenisPengajuan::PerpanjanganMelahirkan->value)
            ->whereDate('tgl_izin', $pengajuan->tanggalAkhir()->copy()->addDay())->exists()) {
            throw new AturanBisnisException('Selesaikan atau batalkan perpanjangan terlebih dahulu.');
        }

        $pengajuan->update([
            'status_approved' => StatusPengajuan::Menunggu->value,
            'catatan_hr' => null,
            'diputuskan_oleh' => null,
            'diputuskan_pada' => null,
            'notifikasi_dibaca_pada' => null,
        ]);
    }
}
