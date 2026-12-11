<?php

namespace App\Services;

use App\Enums\StatusHarian;
use App\Models\Karyawan;
use Carbon\CarbonInterface;
use Generator;
use Illuminate\Support\Carbon;

/** Apresiasi personal, bukan penilaian KPI. Selalu dihitung dari data presensi yang sah. */
class StreakService
{
    public function __construct(private readonly RekapService $rekap) {}

    /**
     * Hitung sejak presensi masuk pertama sampai hari ini, lintas bulan/tahun.
     * Data diambil per tahun (maksimum 366 hari per batch), bukan seluruh histori sekaligus.
     *
     * @return array{kehadiran:int, kehadiran_terbaik:int, tepat_waktu:int, tepat_waktu_terbaik:int, total_lengkap:int}
     */
    public function ringkasan(Karyawan $karyawan): array
    {
        return $this->evaluasi($karyawan)['streak'];
    }

    /** Satu pemindaian histori untuk streak, tanggal pencapaian, dan progres Perfect Month. */
    public function evaluasi(Karyawan $karyawan): array
    {
        $hariIni = now()->startOfDay();
        $pertama = $karyawan->presensi()
            ->whereNotNull('jam_in')
            ->where('tanggal_presensi', '<=', $hariIni->toDateString())
            ->min('tanggal_presensi');

        // Bulan pertama diperiksa utuh agar bagian awal bulan tidak dianggap sempurna.
        // Karyawan tanpa presensi pun mendapatkan progres jadwal bulan berjalan.
        $awal = $pertama ? Carbon::parse($pertama)->startOfMonth() : $hariIni->copy()->startOfMonth();
        return $this->evaluasiBaris($this->riwayat($karyawan, $awal, $hariIni->copy()->endOfMonth()->startOfDay()), $hariIni);
    }

    /** @return Generator<int, array<string, mixed>> */
    private function riwayat(Karyawan $karyawan, CarbonInterface $awal, CarbonInterface $akhir): Generator
    {
        for ($mulai = $awal->copy(); $mulai->lte($akhir); $mulai = $batas->copy()->addDay()) {
            $batas = $mulai->copy()->endOfYear()->startOfDay();
            if ($batas->gt($akhir)) {
                $batas = $akhir->copy();
            }

            $ctx = $this->rekap->muat(collect([$karyawan]), $mulai, $batas);
            yield from $this->rekap->baris($karyawan, $ctx, $mulai, $batas);
            unset($ctx);
        }
    }

    /**
     * Baris berasal dari RekapService, terurut dari tanggal terlama ke terbaru.
     * Hari ini belum final bila belum lengkap; tidak menghapus streak sebelum hari berakhir.
     *
     * @param iterable<array<string, mixed>> $baris
     * @return array{kehadiran:int, kehadiran_terbaik:int, tepat_waktu:int, tepat_waktu_terbaik:int, total_lengkap:int}
     */
    public function hitung(iterable $baris, CarbonInterface $hariIni): array
    {
        return $this->evaluasiBaris($baris, $hariIni)['streak'];
    }

    /** Baris terurut, lengkap per tanggal jika dipakai untuk badge bulanan. */
    public function evaluasiBaris(iterable $baris, CarbonInterface $hariIni): array
    {
        $hasil = ['kehadiran' => 0, 'kehadiran_terbaik' => 0, 'tepat_waktu' => 0, 'tepat_waktu_terbaik' => 0, 'total_lengkap' => 0];
        $tanggalBadge = [];
        $bulan = [];
        $hariIni = $hariIni->copy()->startOfDay();
        $bulanIni = $hariIni->format('Y-m');

        foreach ($baris as $b) {
            $tanggal = $b['tanggal']->copy()->startOfDay();
            $status = $b['status'];
            $key = $tanggal->format('Y-m');
            $netral = in_array($status, [StatusHarian::Libur, StatusHarian::TanpaJadwal, StatusHarian::Izin, StatusHarian::Sakit, StatusHarian::Cuti], true);
            $lengkap = in_array($status, [StatusHarian::Hadir, StatusHarian::Terlambat], true)
                && ! empty($b['jam_in']) && ! empty($b['jam_out']);
            $tepat = $lengkap && $status === StatusHarian::Hadir;

            $bulan[$key] ??= ['wajib' => 0, 'tepat' => 0, 'tanggal' => 0, 'jumlah_hari' => $tanggal->daysInMonth];
            $bulan[$key]['tanggal']++;
            if (! $netral) {
                $bulan[$key]['wajib']++;
                if ($tepat && $tanggal->lte($hariIni)) {
                    $bulan[$key]['tepat']++;
                }
            }

            if ($tanggal->gt($hariIni) || $netral) {
                continue;
            }
            if (! $lengkap) {
                if ($tanggal->lt($hariIni)) {
                    $hasil['kehadiran'] = 0;
                    $hasil['tepat_waktu'] = 0;
                }
                continue;
            }

            $hasil['kehadiran']++;
            $hasil['total_lengkap']++;
            $hasil['kehadiran_terbaik'] = max($hasil['kehadiran_terbaik'], $hasil['kehadiran']);
            $hasil['tepat_waktu'] = $tepat ? $hasil['tepat_waktu'] + 1 : 0;
            $hasil['tepat_waktu_terbaik'] = max($hasil['tepat_waktu_terbaik'], $hasil['tepat_waktu']);

            foreach ([
                'langkah_pertama' => $hasil['total_lengkap'] >= 1,
                'konsisten' => $hasil['kehadiran'] >= 5,
                'tepat_waktu' => $hasil['tepat_waktu'] >= 10,
                'disiplin_emas' => $hasil['tepat_waktu'] >= 30,
                'century_club' => $hasil['total_lengkap'] >= 100,
            ] as $kode => $tercapai) {
                if ($tercapai) {
                    $tanggalBadge[$kode] ??= $tanggal->toDateString();
                }
            }
        }

        foreach ($bulan as $key => $data) {
            if ($key < $bulanIni && $data['tanggal'] === $data['jumlah_hari']
                && $data['wajib'] > 0 && $data['wajib'] === $data['tepat']) {
                $tanggalBadge['perfect_month'] ??= Carbon::parse($key.'-01')->endOfMonth()->toDateString();
            }
        }

        return [
            'streak' => $hasil,
            'tanggal_badge' => $tanggalBadge,
            'bulan' => $bulan[$bulanIni] ?? ['wajib' => 0, 'tepat' => 0, 'tanggal' => 0, 'jumlah_hari' => $hariIni->daysInMonth],
        ];
    }
}
