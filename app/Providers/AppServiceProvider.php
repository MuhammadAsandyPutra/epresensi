<?php

namespace App\Providers;

use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\PresensiTahan;
use App\Services\PresensiService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Di produksi semua URL (route, asset, foto) dibuat https agar tidak diblokir sebagai mixed content.
        if (config('app.env') === 'production' || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Username dan NIK akun yang sama berbagi batas percobaan masuk.
        RateLimiter::for('login', function (Request $request) {
            $identitas = $request->input($request->routeIs('login.proses') ? 'nik' : 'email');
            if (! is_string($identitas)) {
                $identitas = '';
            }
            if ($request->routeIs('login.proses') && $identitas !== '' && strlen($identitas) <= 40) {
                $identitas = Karyawan::nikUntukLogin($identitas) ?? $identitas;
            }

            return Limit::perMinute(5)->by($request->ip().'|'.strtolower($identitas));
        });

        // Login/pendaftaran biometrik: pembatasan per IP (tidak ada identitas yang diketik pada login biometrik).
        RateLimiter::for('passkey', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        // Tombol presensi di menu bawah portal karyawan: QR untuk karyawan biasa, selfie untuk karyawan lapangan.
        View::composer('layouts.nav-karyawan', function ($view) {
            $karyawan = Auth::guard('karyawan')->user();
            $view->with('tombolPresensi', $karyawan
                ? app(PresensiService::class)->tombolPresensi($karyawan)
                : ['selfie' => true, 'qr' => false]);
            $view->with('notifPengajuan', $karyawan && Schema::hasColumn('pengajuan_izin', 'notifikasi_dibaca_pada')
                ? PengajuanIzin::query()->where('nik', $karyawan->nik)->notifikasiBelumDibaca()->count() : 0);
        });

        // Lencana pada menu sidebar panel. Direksi: yang menunggu keputusannya.
        // HR/Admin: yang belum ditandai "diketahui". (Kolom baru dicek dulu agar halaman tidak error
        // pada saat deploy sebelum `php artisan migrate` dijalankan.)
        View::composer('layouts.admin', function ($view) {
            $user = Auth::guard('user')->user();
            $pengajuan = 0;
            $lembur = 0;
            $pulangCepat = 0;
            $luar = 0;

            if ($user && Schema::hasTable('pengajuan_izin')) {
                $baru = Schema::hasColumn('presensi', 'lembur_status');
                $barePc = Schema::hasColumn('presensi', 'pulang_cepat_status');
                $adaTahan = Schema::hasTable('presensi_tahan');

                if ($user->isDireksi()) {
                    $pengajuan = PengajuanIzin::query()->where('status_approved', 0)->count();
                    $lembur = $baru ? Presensi::query()->where('lembur_status', 0)->count() : 0;
                    $pulangCepat = $barePc ? Presensi::query()->where('pulang_cepat_status', 0)->count() : 0;
                    $luar = $adaTahan ? PresensiTahan::query()->menunggu()->count() : 0;
                } elseif ($baru) {
                    $pengajuan = PengajuanIzin::query()->whereNull('diketahui_hr_pada')->where('status_approved', '!=', 3)->count();
                    $lembur = Presensi::query()->whereNotNull('lembur_status')->whereNull('lembur_diketahui_pada')->count();
                    $pulangCepat = $barePc ? Presensi::query()->whereNotNull('pulang_cepat_status')->whereNull('pulang_cepat_diketahui_pada')->count() : 0;
                    $luar = $adaTahan ? PresensiTahan::query()->whereNull('diketahui_pada')->count() : 0;
                } else {
                    $pengajuan = PengajuanIzin::query()->where('status_approved', 0)->count();
                }
            }

            $view->with(['badgePengajuan' => $pengajuan, 'badgeLembur' => $lembur, 'badgePulangCepat' => $pulangCepat, 'badgeLuar' => $luar, 'jumlahMenunggu' => $pengajuan]);
        });
    }
}
