@php
    $user = auth('user')->user();
    $menu = fn (string $pola) => request()->routeIs($pola) ? 'active' : '';
@endphp
<aside class="navbar navbar-vertical navbar-expand-lg d-print-none" data-bs-theme="dark">
    <div class="container-fluid">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu-samping" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <h1 class="navbar-brand navbar-brand-autodark">
            <a href="{{ route('panel.dashboard') }}" class="d-flex align-items-center gap-2 text-white text-decoration-none">
                <img src="{{ asset('assets/img/logo_bprs.jpeg') }}" width="32" height="32" class="rounded" alt="Logo">
                <span class="fs-4">E-Presensi</span>
            </a>
        </h1>
        <div class="collapse navbar-collapse" id="menu-samping">
            <ul class="navbar-nav pt-lg-3">
                <li class="nav-item"><a class="nav-link {{ $menu('panel.dashboard') }}" href="{{ route('panel.dashboard') }}"><span class="nav-link-icon"><i class="ti ti-layout-dashboard"></i></span><span class="nav-link-title">Dashboard</span></a></li>
                <li class="nav-item"><a class="nav-link {{ $menu('panel.monitoring') }}" href="{{ route('panel.monitoring') }}"><span class="nav-link-icon"><i class="ti ti-map-pin"></i></span><span class="nav-link-title">Monitoring Presensi</span></a></li>
                <li class="nav-item"><a class="nav-link {{ $menu('panel.pengajuan.*') }}" href="{{ route('panel.pengajuan.index') }}"><span class="nav-link-icon"><i class="ti ti-calendar-event"></i></span><span class="nav-link-title">Izin / Sakit / Cuti / Tugas Luar</span>
                    @if ($badgePengajuan > 0)<span class="badge bg-red ms-auto" title="{{ $user->isDireksi() ? 'Menunggu keputusan Anda' : 'Belum diketahui' }}">{{ $badgePengajuan }}</span>@endif</a></li>
                <li class="nav-item"><a class="nav-link {{ $menu('panel.lembur.*') }}" href="{{ route('panel.lembur.index') }}"><span class="nav-link-icon"><i class="ti ti-clock-plus"></i></span><span class="nav-link-title">Lembur</span>
                    @if ($badgeLembur > 0)<span class="badge bg-red ms-auto" title="{{ $user->isDireksi() ? 'Menunggu keputusan Anda' : 'Belum diketahui' }}">{{ $badgeLembur }}</span>@endif</a></li>
                <li class="nav-item"><a class="nav-link {{ $menu('panel.pulang-cepat.*') }}" href="{{ route('panel.pulang-cepat.index') }}"><span class="nav-link-icon"><i class="ti ti-door-exit"></i></span><span class="nav-link-title">Pulang Lebih Awal</span>
                    @if ($badgePulangCepat > 0)<span class="badge bg-red ms-auto" title="{{ $user->isDireksi() ? 'Menunggu keputusan Anda' : 'Belum diketahui' }}">{{ $badgePulangCepat }}</span>@endif</a></li>
                <li class="nav-item"><a class="nav-link {{ $menu('panel.presensi-luar.*') }}" href="{{ route('panel.presensi-luar.index') }}"><span class="nav-link-icon"><i class="ti ti-map-pin-pause"></i></span><span class="nav-link-title">Presensi Luar Kantor</span>
                    @if ($badgeLuar > 0)<span class="badge bg-red ms-auto" title="{{ $user->isDireksi() ? 'Menunggu keputusan Anda' : 'Belum diketahui' }}">{{ $badgeLuar }}</span>@endif</a></li>
                @if ($user->penerimaInfo())
                <li class="nav-item"><a class="nav-link {{ $menu('panel.pengumuman.*') }}" href="{{ route('panel.pengumuman.index') }}"><span class="nav-link-icon"><i class="ti ti-speakerphone" aria-hidden="true"></i></span><span class="nav-link-title">Pengumuman</span></a></li>
                <li class="nav-item"><a class="nav-link {{ $menu('panel.qr-kantor*') }}" href="{{ route('panel.qr-kantor') }}"><span class="nav-link-icon"><i class="ti ti-qrcode"></i></span><span class="nav-link-title">QR Kantor</span></a></li>
                <li class="nav-item"><a class="nav-link {{ $menu('panel.koreksi.*') }}" href="{{ route('panel.koreksi.index') }}"><span class="nav-link-icon"><i class="ti ti-edit-circle"></i></span><span class="nav-link-title">Koreksi Presensi</span></a></li>
                @endif
                <li class="nav-item"><a class="nav-link {{ $menu('panel.kpi*') }}" href="{{ route('panel.kpi') }}"><span class="nav-link-icon"><i class="ti ti-chart-bar"></i></span><span class="nav-link-title">KPI Karyawan</span></a></li>
                <li class="nav-item"><a class="nav-link {{ $menu('panel.laporan*') }}" href="{{ route('panel.laporan') }}"><span class="nav-link-icon"><i class="ti ti-file-text"></i></span><span class="nav-link-title">Laporan &amp; Rekap</span></a></li>

                @if ($user->penerimaInfo())
                {{-- Data master & pengaturan: Admin dan HR (Direksi hanya memantau dan memutuskan) --}}
                <li class="nav-item mt-3"><span class="nav-link text-secondary text-uppercase fs-5 fw-bold">Data Master</span></li>
                <li class="nav-item"><a class="nav-link {{ $menu('panel.karyawan.*') }}" href="{{ route('panel.karyawan.index') }}"><span class="nav-link-icon"><i class="ti ti-users"></i></span><span class="nav-link-title">Karyawan</span></a></li>
                <li class="nav-item"><a class="nav-link {{ $menu('panel.departemen.*') }}" href="{{ route('panel.departemen.index') }}"><span class="nav-link-icon"><i class="ti ti-building"></i></span><span class="nav-link-title">Departemen</span></a></li>
                <li class="nav-item"><a class="nav-link {{ $menu('panel.rotasi-sabtu.*') }}" href="{{ route('panel.rotasi-sabtu.edit') }}"><span class="nav-link-icon"><i class="ti ti-calendar-event"></i></span><span class="nav-link-title">Rotasi Sabtu</span></a></li>
                <li class="nav-item"><a class="nav-link {{ $menu('panel.hari-libur.*') }}" href="{{ route('panel.hari-libur.index') }}"><span class="nav-link-icon"><i class="ti ti-beach"></i></span><span class="nav-link-title">Hari Libur</span></a></li>
                <li class="nav-item"><a class="nav-link {{ $menu('panel.pengaturan*') }}" href="{{ route('panel.pengaturan') }}"><span class="nav-link-icon"><i class="ti ti-adjustments"></i></span><span class="nav-link-title">Pengaturan KPI &amp; Kebijakan</span></a></li>

                @endif

                @if ($user->isAdmin())
                    <li class="nav-item mt-3"><span class="nav-link text-secondary text-uppercase fs-5 fw-bold">Konfigurasi (Admin)</span></li>
                    <li class="nav-item"><a class="nav-link {{ $menu('panel.uji.*') }}" href="{{ route('panel.uji.index') }}"><span class="nav-link-icon"><i class="ti ti-bell"></i></span>Uji Notifikasi</a></li>
                    <li class="nav-item"><a class="nav-link {{ $menu('panel.cabang.*') }}" href="{{ route('panel.cabang.index') }}"><span class="nav-link-icon"><i class="ti ti-map-2"></i></span><span class="nav-link-title">Lokasi Kantor</span></a></li>
                    <li class="nav-item"><a class="nav-link {{ $menu('panel.jam-kerja.*') }}" href="{{ route('panel.jam-kerja.index') }}"><span class="nav-link-icon"><i class="ti ti-clock"></i></span><span class="nav-link-title">Jam Kerja</span></a></li>
                    <li class="nav-item"><a class="nav-link {{ $menu('panel.pengguna.*') }}" href="{{ route('panel.pengguna.index') }}"><span class="nav-link-icon"><i class="ti ti-user-shield"></i></span><span class="nav-link-title">Akun Panel</span></a></li>
                    <li class="nav-item"><a class="nav-link {{ $menu('panel.log') }}" href="{{ route('panel.log') }}"><span class="nav-link-icon"><i class="ti ti-history"></i></span><span class="nav-link-title">Log Aktivitas</span></a></li>
                @endif
            </ul>
            <div class="mt-auto pt-4 pb-2 w-100">
                <div class="text-white small mb-2">{{ $user->name }} <span class="badge bg-yellow-lt text-uppercase ms-1">{{ $user->role }}</span></div>
                <form method="POST" action="{{ route('panel.logout') }}">
                    @csrf
                    <button class="btn btn-outline-light btn-sm w-100"><i class="ti ti-logout me-1"></i>Keluar</button>
                </form>
            </div>
        </div>
    </div>
</aside>
