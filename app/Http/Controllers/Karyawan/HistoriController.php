<?php

namespace App\Http\Controllers\Karyawan;

use App\Enums\StatusHarian;
use App\Http\Controllers\Controller;
use App\Services\RekapService;
use App\Services\AchievementService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HistoriController extends Controller
{
    public function index(Request $request, RekapService $rekap, AchievementService $achievement): View
    {
        $data = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2020,2100'],
        ]);
        $bulan = (int) ($data['bulan'] ?? now()->month);
        $tahun = (int) ($data['tahun'] ?? now()->year);

        $karyawan = Auth::guard('karyawan')->user();
        $awal = Carbon::create($tahun, $bulan, 1)->startOfDay();
        $akhir = $awal->copy()->endOfMonth()->startOfDay();

        $baris = $rekap->baris($karyawan, $rekap->muat(collect([$karyawan]), $awal, $akhir), $awal, $akhir);

        // Kalender mempertahankan semua tanggal dari RekapService, termasuk rotasi Sabtu.
        // Statistik hanya memakai tanggal yang sudah berlangsung.
        $berjalan = $baris->filter(fn ($b) => ! $b['tanggal']->isFuture() || $b['tanggal']->isToday());
        $hadir = $berjalan->filter(fn ($b) => in_array($b['status'], [StatusHarian::Hadir, StatusHarian::Terlambat], true) && $b['jam_in']);
        $tepat = $hadir->filter(fn ($b) => $b['status'] === StatusHarian::Hadir)->count();

        $pencapaian = $achievement->koleksi($karyawan);

        return view('karyawan.histori', [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'baris' => $baris,
            'awal' => $awal,
            'streak' => $pencapaian['streak'],
            'pencapaian' => $pencapaian,
            'ringkasan' => [
                'hadir' => $hadir->count(),
                'terlambat' => $hadir->count() - $tepat,
                'izin' => $berjalan->filter(fn ($b) => in_array($b['status'], [StatusHarian::Izin, StatusHarian::Sakit, StatusHarian::Cuti], true))->count(),
                'alpa' => $berjalan->filter(fn ($b) => $b['status'] === StatusHarian::Alpa)->count(),
                'tepat' => $hadir->isEmpty() ? null : (int) round(100 * $tepat / $hadir->count()),
            ],
        ]);
    }
}
