<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ asset('assets/js/tema-admin.js') }}?v={{ filemtime(public_path('assets/js/tema-admin.js')) }}"></script>
    <title>@yield('judul', 'Panel') | {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0-beta20/dist/css/tabler.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@2.47.0/tabler-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="{{ asset('assets/css/skeleton.css') }}?v={{ @filemtime(public_path('assets/css/skeleton.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}?v={{ @filemtime(public_path('assets/css/admin.css')) }}">
    <script src="{{ asset('assets/js/skeleton.js') }}?v={{ @filemtime(public_path('assets/js/skeleton.js')) }}" data-fallback-photo="{{ asset('assets/img/no_photo.png') }}"></script>
    <script defer src="{{ asset('assets/js/admin.js') }}?v={{ @filemtime(public_path('assets/js/admin.js')) }}"></script>
    @stack('head')
    <link rel="stylesheet" href="{{ asset('assets/css/tema-admin.css') }}?v={{ filemtime(public_path('assets/css/tema-admin.css')) }}">
</head>
<body class="panel">
    @include('partials.splash')
    @php
        $panelUser = auth('user')->user();
        $badgeLabel = $panelUser->isDireksi() ? 'Menunggu keputusan Anda' : 'Belum diketahui HR';
        $inbox = [
            ['Izin, sakit, cuti & tugas luar', 'panel.pengajuan.index', $badgePengajuan],
            ['Lembur', 'panel.lembur.index', $badgeLembur],
            ['Pulang lebih awal', 'panel.pulang-cepat.index', $badgePulangCepat],
            ['Presensi luar kantor', 'panel.presensi-luar.index', $badgeLuar],
        ];
        $inboxCount = array_sum(array_column($inbox, 2));
        $isHome = request()->routeIs('panel.dashboard');
    @endphp
    <a class="visually-hidden-focusable panel-skip" href="#isi-panel">Lewati navigasi</a>
    @include('layouts.sidebar-admin')

    <div class="panel-workspace">
        <header class="panel-top d-print-none">
            <button type="button" class="panel-icon" id="panel-toggle" aria-controls="panel-side" aria-label="Tampilkan atau sembunyikan menu">
                <i class="ti ti-layout-sidebar" aria-hidden="true"></i>
            </button>
            @if ($isHome)
                <h1>@yield('judul')</h1>
            @else
                <a class="panel-home" href="{{ route('panel.dashboard') }}">Dashboard</a>
                <i class="ti ti-chevron-right panel-crumb" aria-hidden="true"></i>
                <span class="panel-current">@yield('judul')</span>
            @endif
            <button id="panel-find" class="panel-find" type="button" aria-haspopup="dialog" aria-label="Cari menu">
                <i class="ti ti-search" aria-hidden="true"></i><span>Cari menu...</span><kbd>Ctrl K</kbd>
            </button>
            @include('partials.tombol-tema-admin')
            <details class="panel-pop">
                <summary class="panel-icon" aria-label="Notifikasi, {{ $inboxCount }} pengajuan"><i class="ti ti-bell" aria-hidden="true"></i>
                    @if ($inboxCount)<span class="panel-dot"></span>@endif
                </summary>
                <div class="panel-popover panel-notices">
                    <strong>{{ $badgeLabel }}</strong>
                    @foreach ($inbox as [$label, $target, $count])
                        @if ($count)
                            <a href="{{ route($target, $panelUser->isDireksi() ? ['status' => 0] : ['diketahui' => 0]) }}">{{ $label }} <span class="panel-count">{{ $count }}</span></a>
                        @endif
                    @endforeach
                    @unless ($inboxCount)<p>Tidak ada pengajuan baru.</p>@endunless
                </div>
            </details>
            <details class="panel-pop panel-account">
                <summary aria-label="Menu akun {{ $panelUser->name }}">
                    <span class="panel-initial">{{ mb_strtoupper(mb_substr($panelUser->name, 0, 1)) }}</span>
                    <span class="panel-identity">{{ $panelUser->name }}<small>{{ $panelUser::ROLE_LABEL[$panelUser->role] ?? $panelUser->role }}</small></span>
                    <i class="ti ti-chevron-down" aria-hidden="true"></i>
                </summary>
                <div class="panel-popover">
                    <strong>{{ $panelUser->name }}</strong>
                    <p>{{ $panelUser->email }}</p>
                    <form method="POST" action="{{ route('panel.logout') }}">
                        @csrf
                        <button type="submit"><i class="ti ti-logout" aria-hidden="true"></i>Keluar</button>
                    </form>
                </div>
            </details>
        </header>

        <main id="isi-panel" class="panel-content" tabindex="-1">
            @unless ($isHome)
                <div class="panel-heading d-print-none">
                    <h1>@yield('judul')</h1>
                    @hasSection('aksi')<div class="panel-actions">@yield('aksi')</div>@endif
                </div>
            @endunless
            <div data-skeleton-page>
                @include('partials.skeleton-navigation')
                <div class="skeleton-page-content">
                    @include('partials.flash')
                    @yield('content')
                </div>
            </div>
        </main>
        <footer class="panel-footer d-print-none">&copy; {{ date('Y') }} PT BPRS Barkah Gemadana &middot; Sistem Presensi</footer>
    </div>

    <dialog class="panel-search" aria-label="Pencarian menu">
        <div>
            <i class="ti ti-search" aria-hidden="true"></i>
            <input type="search" placeholder="Cari menu panel..." aria-label="Cari menu panel" autocomplete="off" autofocus>
            <form method="dialog"><button class="panel-icon" aria-label="Tutup pencarian"><i class="ti ti-x"></i></button></form>
        </div>
        <nav aria-label="Hasil pencarian"></nav>
        <p role="status" hidden>Menu tidak ditemukan. Coba kata lain.</p>
    </dialog>
    <script src="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0-beta20/dist/js/tabler.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    @stack('scripts')
</body>
</html>
