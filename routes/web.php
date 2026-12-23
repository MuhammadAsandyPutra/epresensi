<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\KaryawanLoginController;
use App\Http\Controllers\Auth\PasskeyLoginController;
use App\Http\Controllers\BerkasController;
use App\Http\Controllers\Karyawan;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Peta URL
|--------------------------------------------------------------------------
|  /          -> portal KARYAWAN (guard `karyawan`, login NIK atau username)
|  /panel     -> portal HR/ADMIN (guard `user`, login email)
| Setiap fitur memiliki controller sendiri di namespace portalnya:
|  App\Http\Controllers\Karyawan\*  dan  App\Http\Controllers\Admin\*
*/

// ---------------------------------------------------------------- Portal karyawan
Route::middleware('guest:karyawan')->group(function () {
    Route::get('/', [KaryawanLoginController::class, 'form'])->name('login');
    Route::post('/login', [KaryawanLoginController::class, 'login'])->middleware('throttle:login')->name('login.proses');

    // Masuk dengan biometrik (Face ID / sidik jari)
    Route::post('/passkey/login/opsi', [PasskeyLoginController::class, 'opsi'])->middleware('throttle:passkey')->name('passkey.login.opsi');
    Route::post('/passkey/login', [PasskeyLoginController::class, 'masuk'])->middleware('throttle:passkey')->name('passkey.login');
});

// 'sandi.diganti': karyawan yang belum mengganti sandi bawaan hanya bisa membuka Profil (lihat WajibGantiSandi).
Route::middleware(['auth:karyawan', 'sandi.diganti'])->group(function () {
    Route::match(["post", "delete"], "/pengingat-pulang", Karyawan\PengingatController::class)->middleware("throttle:30,1")->name("pengingat");
    Route::post('/logout', [KaryawanLoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [Karyawan\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/dompet', Karyawan\DompetController::class)->name('dompet');
    Route::get('/kehadiran', Karyawan\KehadiranController::class)->name('kehadiran');

    Route::get('/presensi/create', [Karyawan\PresensiController::class, 'create'])->name('presensi.create');
    Route::post('/presensi/gps', [Karyawan\PresensiController::class, 'gps'])->middleware('throttle:30,1')->name('presensi.gps');
    Route::post('/presensi/store', [Karyawan\PresensiController::class, 'store'])->middleware('throttle:30,1')->name('presensi.store');
    Route::get('/presensi/qr', [Karyawan\PresensiQrController::class, 'create'])->name('presensi.qr');
    Route::post('/presensi/qr/store', [Karyawan\PresensiQrController::class, 'store'])->middleware('throttle:30,1')->name('presensi.qr.store');
    Route::get('/presensi/histori', [Karyawan\HistoriController::class, 'index'])->name('histori');

    Route::get('/presensi/izin', [Karyawan\PengajuanController::class, 'index'])->name('izin.index');
    Route::get('/presensi/izin/buat', [Karyawan\PengajuanController::class, 'create'])->name('izin.create');
    Route::get('/presensi/izin/estimasi', [Karyawan\PengajuanController::class, 'estimasi'])->middleware('throttle:60,1')->name('izin.estimasi');
    Route::post('/presensi/izin/pratinjau', [Karyawan\PengajuanController::class, 'pratinjau'])->middleware('throttle:30,1')->name('izin.pratinjau');
    Route::post('/presensi/izin/{pengajuan}/baca', [Karyawan\PengajuanController::class, 'bacaNotifikasi'])->name('izin.baca');
    Route::post('/presensi/izin', [Karyawan\PengajuanController::class, 'store'])->name('izin.store');
    Route::post('/presensi/izin/{pengajuan}/batal', [Karyawan\PengajuanController::class, 'batal'])->name('izin.batal');

    Route::get('/editprofile', [Karyawan\ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/editprofile', [Karyawan\ProfilController::class, 'update'])->name('profil.update');

    // Biometrik: daftar (wajib konfirmasi kata sandi), hapus, dan tunda popup pengingat
    Route::post('/passkey/daftar/opsi', [Karyawan\PasskeyController::class, 'opsi'])->middleware('throttle:passkey')->name('passkey.daftar.opsi');
    Route::post('/passkey/daftar', [Karyawan\PasskeyController::class, 'simpan'])->middleware('throttle:passkey')->name('passkey.daftar');
    Route::delete('/passkey/{passkey}', [Karyawan\PasskeyController::class, 'hapus'])->whereNumber('passkey')->name('passkey.hapus');
    Route::post('/keamanan/tunda', [Karyawan\PasskeyController::class, 'tunda'])->name('keamanan.tunda');
});

// Berkas privat (foto presensi, foto profil, lampiran): hanya pemilik atau HR/Admin.
Route::middleware('auth:karyawan,user')->prefix('berkas')->name('berkas.')->group(function () {
    Route::get('/presensi/{presensi}/{jenis}', [BerkasController::class, 'presensi'])->whereIn('jenis', ['in', 'out'])->name('presensi');
    Route::get('/tahan/{tahan}/{jenis}', [BerkasController::class, 'tahan'])->whereIn('jenis', ['in', 'out'])->name('tahan');
    Route::get('/profil/{karyawan}', [BerkasController::class, 'profil'])->name('profil');
    Route::get('/lampiran/{pengajuan}', [BerkasController::class, 'lampiran'])->name('lampiran');
});

// ---------------------------------------------------------------- Portal HR / Admin
Route::prefix('panel')->name('panel.')->group(function () {
    Route::middleware('guest:user')->group(function () {
        Route::get('/', [AdminLoginController::class, 'form'])->name('login');
        Route::post('/login', [AdminLoginController::class, 'login'])->middleware('throttle:login')->name('login.proses');
    });

    // Dapat dibuka Admin, HR, dan Direksi (HR/Admin = pemantau, Direksi = pemberi persetujuan).
    Route::middleware(['auth:user', 'role:admin,hr,direksi'])->group(function () {
        Route::post('/logout', [AdminLoginController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

        // Monitoring, pengajuan, dan lembur (hanya daftar; keputusan ada di grup Direksi di bawah)
        Route::get('/monitoring', [Admin\MonitoringController::class, 'index'])->name('monitoring');
        Route::get('/pengajuan', [Admin\PengajuanController::class, 'index'])->name('pengajuan.index');
        Route::get('/lembur', [Admin\LemburController::class, 'index'])->name('lembur.index');
        Route::get('/pulang-cepat', [Admin\PulangCepatController::class, 'index'])->name('pulang-cepat.index');
        Route::get('/presensi-luar', [Admin\PresensiLuarController::class, 'index'])->name('presensi-luar.index');

        // Laporan
        Route::get('/laporan', [Admin\LaporanController::class, 'index'])->name('laporan');
        Route::get('/laporan/presensi', [Admin\LaporanController::class, 'presensi'])->name('laporan.presensi');
        Route::get('/laporan/presensi/csv', [Admin\LaporanController::class, 'presensiCsv'])->name('laporan.presensi.csv');
        Route::get('/laporan/rekap', [Admin\LaporanController::class, 'rekap'])->name('laporan.rekap');
        Route::get('/laporan/rekap/csv', [Admin\LaporanController::class, 'rekapCsv'])->name('laporan.rekap.csv');

        // KPI (hanya baca)
        Route::get('/kpi', [Admin\KpiController::class, 'index'])->name('kpi');
        Route::get('/kpi/csv', [Admin\KpiController::class, 'csv'])->name('kpi.csv');
        Route::get('/kpi/{karyawan}', [Admin\KpiController::class, 'show'])->name('kpi.show');
    });

    Route::patch('/pengajuan/{pengajuan}/tanggal', [Admin\PengajuanController::class, 'tanggal'])
        ->middleware(['auth:user', 'role:admin'])->name('pengajuan.tanggal');

    // Keputusan izin/sakit/cuti/tugas luar, lembur, dan pulang lebih awal: khusus Direksi.
    // (Ingin Admin ikut bisa memutuskan? ubah 'role:direksi' menjadi 'role:direksi,admin'
    // dan ubah User::bolehMemutuskan().)
    Route::middleware(['auth:user', 'role:direksi'])->group(function () {
        Route::post('/pengajuan/{pengajuan}/putuskan', [Admin\PengajuanController::class, 'putuskan'])->name('pengajuan.putuskan');
        Route::post('/pengajuan/{pengajuan}/kembalikan', [Admin\PengajuanController::class, 'kembalikan'])->name('pengajuan.kembalikan');
        Route::post('/lembur/{presensi}/putuskan', [Admin\LemburController::class, 'putuskan'])->name('lembur.putuskan');
        Route::post('/lembur/{presensi}/kembalikan', [Admin\LemburController::class, 'kembalikan'])->name('lembur.kembalikan');
        Route::post('/pulang-cepat/{presensi}/putuskan', [Admin\PulangCepatController::class, 'putuskan'])->name('pulang-cepat.putuskan');
        Route::post('/pulang-cepat/{presensi}/kembalikan', [Admin\PulangCepatController::class, 'kembalikan'])->name('pulang-cepat.kembalikan');
        Route::post('/presensi-luar/{tahan}/putuskan', [Admin\PresensiLuarController::class, 'putuskan'])->name('presensi-luar.putuskan');
        Route::post('/presensi-luar/{tahan}/kembalikan', [Admin\PresensiLuarController::class, 'kembalikan'])->name('presensi-luar.kembalikan');
    });

    // Data master & pengaturan, plus penanda "diketahui": HR dan Admin.
    Route::middleware(['auth:user', 'role:admin,hr'])->group(function () {
        Route::get('/dompet', [Admin\DompetController::class, 'index'])->name('dompet.index');
        Route::get('/dompet/rekap/{format}', [Admin\DompetController::class, 'ekspor'])
            ->whereIn('format', ['cetak', 'excel'])->middleware('role:hr')->name('dompet.ekspor');
        // Skema uang harian: HR mengubah, Admin hanya melihat.
        Route::get('/dompet/skema', [Admin\SkemaTunjanganController::class, 'index'])->name('dompet.skema.index');
        Route::get('/dompet/skema/{karyawan}', [Admin\SkemaTunjanganController::class, 'edit'])->name('dompet.skema.edit');
        Route::put('/dompet/skema/{karyawan}', [Admin\SkemaTunjanganController::class, 'update'])->middleware('role:hr')->name('dompet.skema.update');
        Route::delete('/dompet/skema/{karyawan}/{skema}', [Admin\SkemaTunjanganController::class, 'destroy'])
            ->whereNumber('skema')->middleware('role:hr')->name('dompet.skema.destroy');
        Route::get('/dompet/{karyawan}', [Admin\DompetController::class, 'show'])->name('dompet.show');

        Route::resource('pengumuman', Admin\PengumumanController::class)
            ->parameters(['pengumuman' => 'pengumuman'])->only(['index', 'create', 'store', 'edit', 'update']);
        Route::patch('/pengumuman/{pengumuman}/tarik', [Admin\PengumumanController::class, 'tarik'])->name('pengumuman.tarik');

        Route::post('/pengajuan/{pengajuan}/ketahui', [Admin\PengajuanController::class, 'ketahui'])->name('pengajuan.ketahui');
        Route::post('/lembur/{presensi}/ketahui', [Admin\LemburController::class, 'ketahui'])->name('lembur.ketahui');
        Route::post('/pulang-cepat/{presensi}/ketahui', [Admin\PulangCepatController::class, 'ketahui'])->name('pulang-cepat.ketahui');
        Route::post('/presensi-luar/{tahan}/ketahui', [Admin\PresensiLuarController::class, 'ketahui'])->name('presensi-luar.ketahui');

        // Koreksi presensi (karyawan tidak bisa presensi sama sekali / lupa pulang)
        Route::get('/koreksi-presensi', [Admin\KoreksiPresensiController::class, 'index'])->name('koreksi.index');
        Route::post('/koreksi-presensi', [Admin\KoreksiPresensiController::class, 'store'])->name('koreksi.store');
        Route::post('/koreksi-presensi/libur-sabtu', [Admin\KoreksiPresensiController::class, 'liburSabtu'])->name('koreksi.libur-sabtu');

        // Layar QR kantor (presensi tanpa foto): dibuka di perangkat kantor
        Route::get('/qr-kantor', [Admin\QrKantorController::class, 'index'])->name('qr-kantor');
        Route::get('/qr-kantor/token', [Admin\QrKantorController::class, 'token'])->middleware('throttle:60,1')->name('qr-kantor.token');
        Route::post('/qr-kantor/ganti', [Admin\QrKantorController::class, 'ganti'])->name('qr-kantor.ganti');

        Route::get('/pengaturan', [Admin\PengaturanController::class, 'edit'])->name('pengaturan');
        Route::put('/pengaturan/tema', [Admin\PengaturanController::class, 'tema'])->name('pengaturan.tema');
        Route::put('/pengaturan', [Admin\PengaturanController::class, 'update'])->name('pengaturan.update');

        Route::get('/rotasi-sabtu', [Admin\RotasiSabtuController::class, 'edit'])->name('rotasi-sabtu.edit');
        Route::put('/rotasi-sabtu', [Admin\RotasiSabtuController::class, 'update'])->name('rotasi-sabtu.update');

        // Data master yang dikelola HR
        Route::resource('karyawan', Admin\KaryawanController::class)->except('show')->parameters(['karyawan' => 'karyawan']);
        Route::post('/karyawan/{karyawan}/reset-password', [Admin\KaryawanController::class, 'resetPassword'])->name('karyawan.reset-password');
        Route::get('/karyawan/{karyawan}/jadwal', [Admin\JadwalController::class, 'edit'])->name('karyawan.jadwal');
        Route::put('/karyawan/{karyawan}/jadwal', [Admin\JadwalController::class, 'update'])->name('karyawan.jadwal.update');
        Route::resource('departemen', Admin\DepartemenController::class)->except('show')->parameters(['departemen' => 'departemen']);
        Route::resource('hari-libur', Admin\HariLiburController::class)->except('show')->parameters(['hari-libur' => 'hariLibur']);
    });

    // Konfigurasi sistem: khusus Admin
    Route::middleware(['auth:user', 'role:admin'])->group(function () {
        Route::prefix('pengajuan/cuti')->name('pengajuan.cuti.')->group(function () {
            Route::get('/buat', [Admin\CutiKaryawanController::class, 'create'])->name('create');
            Route::post('/pratinjau', [Admin\CutiKaryawanController::class, 'pratinjau'])->name('pratinjau');
            Route::post('/', [Admin\CutiKaryawanController::class, 'store'])->name('store');
        });

        Route::get("/uji-notifikasi", [Admin\UjiNotifikasiController::class, "index"])->name("uji.index");
        Route::post("/uji-notifikasi", [Admin\UjiNotifikasiController::class, "kirim"])->middleware("throttle:5,1")->name("uji.kirim");
        Route::resource('cabang', Admin\CabangController::class)->except('show')->parameters(['cabang' => 'cabang']);
        Route::resource('jam-kerja', Admin\JamKerjaController::class)->except('show')->parameters(['jam-kerja' => 'jamKerja']);
        Route::get('/log', [Admin\LogController::class, 'index'])->name('log');
        Route::resource('pengguna', Admin\PenggunaController::class)->except('show')->parameters(['pengguna' => 'pengguna']);
    });
});
