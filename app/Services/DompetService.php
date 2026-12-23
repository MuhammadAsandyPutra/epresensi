<?php

namespace App\Services;

use App\Enums\StatusHarian;
use App\Models\Karyawan;
use App\Support\Waktu;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class DompetService
{
    public const MAKAN = 30000;

    public const TRANSPORT = 20000;

    public function __construct(private RekapService $rekap) {}

    public function satu(Karyawan $karyawan, CarbonInterface $awal, CarbonInterface $akhir): array
    {
        $ctx = $this->rekap->muat(collect([$karyawan]), $awal, $akhir);

        return $this->hitung($this->rekap->baris($karyawan, $ctx, $awal, $akhir), $ctx['dikecualikan'][$karyawan->nik] ?? [], true);
    }

    /** Gunakan status dari rekap agar jam kerja, toleransi dan koreksi sama dengan laporan presensi. */
    private function hitung(Collection $hari, array $izin, bool $detail): array
    {
        $harian = [];
        $jumlah = $telat = $tanpa = 0;
        foreach ($hari as $r) {
            $status = $r['status'];
            $tanggal = $r['tanggal']->toDateString();
            $libur = in_array($status, [StatusHarian::Libur, StatusHarian::TanpaJadwal], true);
            // Izin yang disetujui tetap mengecualikan tanggal jika ada presensi yang bertumpuk.
            $cuti = $izin[$tanggal] ?? null;
            $masuk = filled($r['jam_in']) && in_array($status, [StatusHarian::Hadir, StatusHarian::Terlambat], true);
            $berhak = $masuk && ! $cuti && ! $libur;
            $tugas = $berhak && $r['tugas_luar'];
            $terlambat = $berhak && ! $tugas && $status === StatusHarian::Terlambat;
            $jumlah += (int) $berhak;
            $telat += (int) $terlambat;
            $tanpa += (int) (! $libur && ! $cuti && ! $masuk);
            if (! $detail) {
                continue;
            }
            $makan = $berhak && ! $terlambat ? self::MAKAN : 0;
            $transport = $berhak ? self::TRANSPORT : 0;
            $jenis = match (true) {
                $libur => 'libur',
                ! $berhak => 'kosong',
                $terlambat => 'telat',
                default => 'penuh',
            };
            $catatan = match (true) {
                $libur => $status->label(),
                $cuti !== null => $cuti->label(),
                $tugas => 'Tugas luar',
                $terlambat => 'Terlambat '.$r['terlambat_menit'].' menit',
                $masuk => 'Hadir',
                $r['tahan'] !== null => 'Menunggu persetujuan presensi',
                $r['tugas_luar'] => 'Tugas luar · Belum presensi masuk',
                $status === StatusHarian::Alpa => $status->label(),
                default => 'Belum presensi masuk',
            };
            if ($r['presensi']?->dikoreksi()) {
                $catatan .= ' · Koreksi HR';
            }
            $harian[] = [
                'tanggal' => $r['tanggal'], 'status' => $catatan, 'masuk' => Waktu::hm($r['jam_in']),
                'jenis' => $jenis,
                'makan' => $makan, 'transport' => $transport, 'total' => $makan + $transport,
            ];
        }
        $penuh = $jumlah - $telat;
        $makan = $penuh * self::MAKAN;
        $transport = $jumlah * self::TRANSPORT;

        return compact('jumlah', 'penuh', 'telat', 'tanpa', 'makan', 'transport') + [
            'total' => $makan + $transport, 'harian' => array_reverse($harian),
        ];
    }

    /** Ringkas per karyawan dalam batch agar rincian harian tak perlu ditahan di memori. */
    public function laporan(array $filter, CarbonInterface $awal, CarbonInterface $akhir): array
    {
        $query = Karyawan::query()->with(['cabang', 'departemen']);
        if (isset($filter['nik'])) {
            $query->whereKey($filter['nik']);
        } else {
            if ($filter['status'] !== 'semua') {
                $query->where('aktif', $filter['status'] === 'aktif');
            }
            foreach (['cabang' => 'kode_cabang', 'departemen' => 'kode_dept'] as $field => $kolom) {
                if (isset($filter[$field])) {
                    $query->where($kolom, $filter[$field]);
                }
            }
            if (isset($filter['cari'])) {
                $nilai = '%'.$filter['cari'].'%';
                $query->where(fn ($q) => $q->where('nik', 'like', $nilai)->orWhere('nama_lengkap', 'like', $nilai));
            }
        }
        $orang = collect();
        $detail = isset($filter['nik']);
        $query->orderBy('nama_lengkap')->orderBy('nik')->chunk(50, function ($batch) use ($orang, $awal, $akhir, $detail) {
            $ctx = $this->rekap->muat($batch, $awal, $akhir);
            foreach ($batch as $k) {
                $angka = $this->hitung($this->rekap->baris($k, $ctx, $awal, $akhir), $ctx['dikecualikan'][$k->nik] ?? [], $detail);
                $orang->push([
                    'nik' => (string) $k->nik, 'nama' => $k->nama_lengkap, 'aktif' => $k->aktif,
                    'cabang' => $k->cabang?->nama_cabang ?? 'Tanpa cabang', 'kode_cabang' => $k->kode_cabang,
                    'departemen' => $k->departemen?->nama_dept ?? 'Tanpa departemen', 'kode_dept' => $k->kode_dept,
                ] + $angka);
            }
        });
        $grup = $filter['grup'];
        $baris = $orang;
        if ($grup !== 'karyawan') {
            $kode = $grup === 'cabang' ? 'kode_cabang' : 'kode_dept';
            $baris = $orang->groupBy($kode)->map(fn ($unit) => [
                'nama' => $unit->first()[$grup], 'kode' => $unit->first()[$kode],
            ] + $this->total($unit))->sortBy('nama')->values();
        }

        return compact('baris', 'orang') + ['total' => $this->total($orang)];
    }

    private function total(Collection $orang): array
    {
        $angka = ['pegawai' => $orang->count()];
        foreach (['jumlah', 'penuh', 'telat', 'tanpa', 'makan', 'transport', 'total'] as $kolom) {
            $angka[$kolom] = $orang->sum($kolom);
        }

        return $angka;
    }
}
