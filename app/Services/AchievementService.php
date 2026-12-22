<?php

namespace App\Services;

use App\Models\BadgeKaryawan;
use App\Models\Karyawan;
use Illuminate\Support\Facades\DB;

/** Badge diturunkan dari rekap sah; bukan data KPI atau input dari klien. */
class AchievementService
{
    private const KATALOG = [
        'langkah_pertama' => ['nama' => 'Langkah Pertama', 'deskripsi' => 'Presensi masuk dan pulang lengkap pertama.', 'ikon' => 'ribbon-outline', 'target' => 1, 'metrik' => 'total_lengkap'],
        'konsisten' => ['nama' => 'Konsisten', 'deskripsi' => '5 hari kerja berturut-turut dengan presensi lengkap.', 'ikon' => 'flame-outline', 'target' => 5, 'metrik' => 'kehadiran_terbaik'],
        'tepat_waktu' => ['nama' => 'Si Paling Tepat Waktu', 'deskripsi' => '10 hari kerja berturut-turut lengkap dan tepat waktu.', 'ikon' => 'time-outline', 'target' => 10, 'metrik' => 'tepat_waktu_terbaik'],
        'perfect_month' => ['nama' => 'Perfect Month', 'deskripsi' => 'Seluruh jadwal wajib terpenuhi tepat waktu dalam satu bulan yang telah berakhir.', 'ikon' => 'trophy-outline', 'target' => 0, 'metrik' => 'bulan'],
        'disiplin_emas' => ['nama' => 'Disiplin Emas', 'deskripsi' => '30 hari kerja berturut-turut lengkap dan tepat waktu.', 'ikon' => 'medal-outline', 'target' => 30, 'metrik' => 'tepat_waktu_terbaik'],
        'century_club' => ['nama' => 'Century Club', 'deskripsi' => '100 hari presensi lengkap secara akumulatif.', 'ikon' => 'shield-checkmark-outline', 'target' => 100, 'metrik' => 'total_lengkap'],
    ];

    public function __construct(private readonly StreakService $streak) {}

    /** Tampilkan lencana tersimpan tanpa menghitung ulang riwayat saat beranda dibuka. */
    public function lencanaProfil(Karyawan $karyawan): ?array
    {
        $aktif = BadgeKaryawan::query()->where('nik', $karyawan->nik)
            ->whereNull('dicabut_pada')->pluck('tanggal_diraih', 'kode')->all();

        // Urutan katalog memecahkan seri tanggal dengan cara yang sama seperti koleksi().
        $kode = collect(self::KATALOG)->only(array_keys($aktif))
            ->sortByDesc(fn ($item, $key) => $aktif[$key])->keys()->first();

        return $kode === null ? null : self::KATALOG[$kode];
    }

    /** Pemberian otomatis, idempoten; koreksi historis dapat mengaktifkan/mencabut badge. */
    public function koleksi(Karyawan $karyawan): array
    {
        // Perhitungan dan sinkronisasi serial per NIK agar dua request bersamaan
        // tidak membuat badge ganda atau menimpa hasil badge satu sama lain.
        return DB::transaction(function () use ($karyawan) {
            Karyawan::query()->whereKey($karyawan->getKey())->lockForUpdate()->firstOrFail();
            $evaluasi = $this->streak->evaluasi($karyawan);
            $streak = $evaluasi['streak'];
            $tanggalBadge = $evaluasi['tanggal_badge'];
            $lama = BadgeKaryawan::query()->where('nik', $karyawan->nik)->get()->keyBy('kode');
            $koleksi = [];

            foreach (self::KATALOG as $kode => $definisi) {
                $tanggal = $tanggalBadge[$kode] ?? null;
                $record = $lama->get($kode);
                $baru = false;

                if ($tanggal !== null) {
                    $baru = $record === null || $record->dicabut_pada !== null;
                    if ($record === null) {
                        BadgeKaryawan::query()->create(['nik' => $karyawan->nik, 'kode' => $kode, 'tanggal_diraih' => $tanggal]);
                    } elseif ($record->tanggal_diraih !== $tanggal || $record->dicabut_pada !== null) {
                        $record->update(['tanggal_diraih' => $tanggal, 'dicabut_pada' => null]);
                    }
                } elseif ($record !== null && $record->dicabut_pada === null) {
                    $record->update(['dicabut_pada' => now()]);
                }

                $bulanan = $definisi['metrik'] === 'bulan';
                $target = $bulanan ? $evaluasi['bulan']['wajib'] : $definisi['target'];
                $progres = $bulanan ? $evaluasi['bulan']['tepat'] : $streak[$definisi['metrik']];
                $koleksi[] = [
                    ...$definisi, 'kode' => $kode, 'terbuka' => $tanggal !== null, 'tanggal' => $tanggal,
                    'baru' => $baru, 'target' => $target, 'progres' => min($progres, $target),
                    'persen' => $tanggal !== null ? 100 : ($target > 0 ? (int) round(100 * min($progres, $target) / $target) : 0),
                ];
            }

            $diraih = collect($koleksi)->where('terbuka', true)->sortByDesc('tanggal')->values();
            return [
                'streak' => $streak,
                'badge' => $koleksi,
                'jumlah' => $diraih->count(),
                'total' => count(self::KATALOG),
                'terbaru' => $diraih->first(),
                'baru' => $diraih->where('baru', true)->values()->all(),
            ];
        }, 3);
    }
}
