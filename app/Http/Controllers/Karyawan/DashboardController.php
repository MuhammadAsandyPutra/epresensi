<?php

namespace App\Http\Controllers\Karyawan;

use App\Enums\StatusHarian;
use App\Http\Controllers\Controller;
use App\Models\PengajuanIzin;
use App\Models\Pengumuman;
use App\Services\AchievementService;
use App\Services\KontenDashboardService;
use App\Services\PengajuanService;
use App\Services\PresensiService;
use App\Services\RekapService;
use App\Support\AktivitasKantor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, RekapService $rekap, PengajuanService $pengajuan, PresensiService $presensi, KontenDashboardService $konten, AchievementService $achievement): View|JsonResponse
    {
        // JSON dimuat setelah dashboard tampil, melalui route yang sama dan guard karyawan.
        if ($request->expectsJson() && $request->query->has('konten')) {
            $jenis = $request->query('konten');
            $kategori = $request->query('kategori', 'ekonomi');

            if ($jenis === 'pencapaian') {
                $hasil = $achievement->koleksi(Auth::guard('karyawan')->user());
                return response()->json(['data' => $hasil])->header('Cache-Control', 'private, no-store');
            }

            if ($jenis === 'ayat') {
                $hasil = $konten->ayat();
            } elseif ($jenis === 'berita' && in_array($kategori, ['ekonomi', 'syariah'], true)) {
                $hasil = $konten->berita($kategori);
            } else {
                return response()->json(['pesan' => 'Jenis konten tidak valid.'], 422);
            }

            return response()->json($hasil, $hasil['data'] === null ? 503 : 200)
                ->header('Cache-Control', 'private, no-store');
        }

        $karyawan = Auth::guard('karyawan')->user()->load('cabang', 'departemen');

        $hariIni = now()->startOfDay();
        $awalBulan = $hariIni->copy()->startOfMonth();
        $konteks = $rekap->muat(collect([$karyawan]), $awalBulan, $hariIni);
        $baris = $rekap->baris($karyawan, $konteks, $awalBulan, $hariIni);

        $hitung = fn (StatusHarian ...$s) => $baris->filter(fn ($b) => in_array($b['status'], $s, true))->count();

        $ringkasan = [
            'hadir' => $hitung(StatusHarian::Hadir, StatusHarian::Terlambat),
            'terlambat' => $hitung(StatusHarian::Terlambat),
            'izin' => $hitung(StatusHarian::Izin, StatusHarian::Sakit),
            'cuti' => $hitung(StatusHarian::Cuti),
            'alpa' => $hitung(StatusHarian::Alpa),
        ];

        return view('karyawan.dashboard', [
            'karyawan' => $karyawan,
            'lencana' => $achievement->lencanaProfil($karyawan),
            'pengumumanAktif' => Pengumuman::untukDashboard(),
            'tombol' => $presensi->tombolPresensi($karyawan), // tombol presensi: QR (karyawan biasa) atau selfie (lapangan)
            'hariIni' => $baris->last(),
            'kantor' => AktivitasKantor::beranda($request, $karyawan, $baris->last(), $konteks),
            'ringkasan' => $ringkasan,
            'riwayat' => $baris->filter(fn ($b) => $b['presensi'])->reverse()->take(7)->values(),
            'sisaCuti' => $pengajuan->sisaCuti($karyawan, $hariIni->year),
            'menunggu' => PengajuanIzin::query()->where('nik', $karyawan->nik)->where('status_approved', 0)->count(),
        ]);
    }
}
