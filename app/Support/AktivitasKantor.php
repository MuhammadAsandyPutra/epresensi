<?php

namespace App\Support;

use App\Enums\StatusHarian;
use App\Models\Karyawan;
use App\Services\JadwalService;
use Illuminate\Http\Request;

/** Informasi tampilan saja. Tidak mengubah jadwal, presensi, atau keputusan Direksi. */
final class AktivitasKantor
{
    private const KUNCI = 'animasi_presensi';

    public static function tandai(Request $request, array $hasil): void
    {
        if ($hasil['ditahan'] ?? false) {
            $request->session()->forget(self::KUNCI);

            return;
        }

        $request->session()->put(self::KUNCI, [
            'nik' => $request->user('karyawan')->nik,
            'jenis' => $hasil['jenis'],
            'waktu' => now()->timestamp,
        ]);
    }

    public static function beranda(Request $request, Karyawan $karyawan, array $hari, array $rekap): array
    {
        // Hanya halaman HTML yang mengambil penanda. Permintaan JSON kartu tidak menghabiskannya.
        $aksi = $request->session()->pull(self::KUNCI);
        $kode = JadwalService::kodePada($karyawan->nik, $hari['tanggal'],
            $rekap['jadwal'][$karyawan->nik] ?? [], $rekap['rotasi']);
        $jam = $rekap['jamKerja'][$kode] ?? null;
        $libur = in_array($hari['status'], [StatusHarian::Libur, StatusHarian::TanpaJadwal], true);
        $gerak = 'diam';

        if (! $libur && ! $hari['tahan']) {
            $tercatat = $hari['jam_out'] ? 'pulang' : ($hari['jam_in'] ? 'masuk' : null);
            if ($aksi && $aksi['nik'] === $karyawan->nik && $aksi['jenis'] === $tercatat
                && $aksi['waktu'] >= max($hari['tanggal']->timestamp, now()->timestamp - 120)) {
                $gerak = $tercatat;
            } elseif ($hari['status'] === StatusHarian::Belum && ! $hari['tugas_luar']) {
                $gerak = 'datang';
            }
        }

        return [
            'libur' => $libur,
            'gerak' => $gerak,
            'awal' => Waktu::hm($jam?->awal_jam_masuk),
            'akhir' => Waktu::hm($jam?->akhir_jam_masuk),
            'pulang' => Waktu::hm($jam?->jam_pulang),
        ];
    }
}
