<?php

namespace App\Services;

use App\Enums\StatusHarian;
use App\Models\Karyawan;

/**
 * Kehadiran hari ini untuk dilihat rekan satu cabang utama.
 *
 * Hanya data seperlunya yang dikirim ke tampilan. Izin, sakit, cuti, dan libur perorangan sengaja
 * digabung menjadi "tidak bertugas" agar alasan pribadi tidak terbuka kepada rekan kerja.
 */
final class KehadiranService
{
    public function __construct(private RekapService $rekap) {}

    /** @return array{libur: ?string, orang: \Illuminate\Support\Collection<int, array<string, mixed>>, jumlah: array<string, int>} */
    public function hariIni(Karyawan $pelihat): array
    {
        $hari = now()->startOfDay();
        $rekan = $pelihat->kode_cabang === null
            ? collect([$pelihat])
            : Karyawan::query()->aktif()->with('departemen')->where('kode_cabang', $pelihat->kode_cabang)
                ->orderBy('nama_lengkap')->orderBy('nik')->get();
        $ctx = $this->rekap->muat($rekan, $hari, $hari);

        $orang = $rekan->map(function (Karyawan $k) use ($ctx, $hari, $pelihat) {
            $r = $this->rekap->baris($k, $ctx, $hari, $hari)->first();
            $kelompok = match (true) {
                in_array($r['status'], [StatusHarian::Hadir, StatusHarian::Terlambat], true) && filled($r['jam_in']) => 'sudah',
                in_array($r['status'], [StatusHarian::Hadir, StatusHarian::Terlambat, StatusHarian::Belum, StatusHarian::Alpa], true) => 'belum',
                default => 'bebas',
            };

            return [
                'nama' => $k->nama_lengkap,
                'jabatan' => implode(' · ', array_filter([$k->jabatan, $k->departemen?->nama_dept])),
                'saya' => $k->nik === $pelihat->nik,
                'kelompok' => $kelompok,
                'tugas_luar' => $kelompok !== 'bebas' && $r['tugas_luar'],
            ];
        })->values();

        $jumlah = ['sudah' => 0, 'belum' => 0, 'bebas' => 0];
        foreach ($orang as $o) {
            $jumlah[$o['kelompok']]++;
        }

        return ['libur' => $ctx['libur'][$hari->toDateString()] ?? null, 'orang' => $orang, 'jumlah' => $jumlah];
    }
}
