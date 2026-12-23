@php
    $groups = [
        'Menu utama' => [
            ['Dashboard', 'layout-dashboard', 'dashboard'],
            ['Monitoring Presensi', 'map-pin', 'monitoring'],
        ],
        'Pengajuan' => [
            ['Izin, Sakit, Cuti & Tugas Luar', 'calendar-event', 'pengajuan.index', $badgePengajuan, 'Izin, sakit, cuti, dan tugas luar'],
            ['Lembur', 'clock-plus', 'lembur.index', $badgeLembur],
            ['Pulang Lebih Awal', 'door-exit', 'pulang-cepat.index', $badgePulangCepat],
            ['Presensi Luar Kantor', 'map-pin-pause', 'presensi-luar.index', $badgeLuar],
        ],
        'Laporan' => [
            ['KPI Karyawan', 'chart-bar', 'kpi'],
            ['Laporan & Rekap', 'file-text', 'laporan'],
        ],
    ];
    if ($panelUser->penerimaInfo()) {
        $groups['Menu utama'][] = ['Pengumuman', 'speakerphone', 'pengumuman.index'];
        $groups['Laporan'][] = ['Rekap Tunjangan', 'wallet', 'dompet.index', 0, 'Uang harian dan nominal bulanan per karyawan, cabang, atau departemen'];
        $groups['Presensi'] = [
            ['QR Kantor', 'qrcode', 'qr-kantor'],
            ['Koreksi Presensi', 'edit-circle', 'koreksi.index'],
            ['Rotasi Sabtu', 'calendar-repeat', 'rotasi-sabtu.edit'],
            ['Hari Libur', 'beach', 'hari-libur.index'],
        ];
        $groups['Data master'] = [
            ['Karyawan', 'users', 'karyawan.index'],
            ['Departemen', 'building', 'departemen.index'],
            ['KPI & Kebijakan', 'adjustments', 'pengaturan', 0, 'Pengaturan'],
        ];
    }
    if ($panelUser->isAdmin()) {
        $groups['Konfigurasi'] = [
            ['Lokasi Kantor', 'map-2', 'cabang.index'],
            ['Jam Kerja', 'clock', 'jam-kerja.index'],
            ['Akun Panel', 'user-shield', 'pengguna.index'],
            ['Log Aktivitas', 'history', 'log'],
            ['Uji Notifikasi', 'bell', 'uji.index'],
        ];
    }
@endphp
<aside id="panel-side" class="panel-side d-print-none" aria-label="Navigasi panel">
    <div class="panel-brand">
        <a href="{{ route('panel.dashboard') }}">
            <span class="panel-logo"><img src="{{ asset('assets/img/logo_bprs.jpeg') }}" alt="" width="68" height="56"></span>
            <span>E-Presensi<small>BPRS Barkah Gemadana</small></span>
        </a>
        <button class="panel-icon panel-mobile" type="button" data-close-side aria-label="Tutup menu"><i class="ti ti-x"></i></button>
    </div>
    <nav id="menu-samping" aria-label="Menu panel">
        @foreach ($groups as $group => $items)
            <section>
                <h2>{{ $group }}</h2>
                @foreach ($items as $item)
                    @php
                        [$label, $icon, $target] = $item;
                        $base = 'panel.'.explode('.', $target)[0];
                        $active = request()->routeIs($base, $base.'.*');
                    @endphp
                    <a class="nav-link {{ $active ? 'active' : '' }}" href="{{ route('panel.'.$target) }}"
                        @if ($active) aria-current="page" @endif
                        @isset($item[4]) data-keywords="{{ $item[4] }}" title="{{ $item[4] }}" @endisset>
                        <i class="ti ti-{{ $icon }}" aria-hidden="true"></i>
                        <span>{{ $label }}</span>
                        @if (($item[3] ?? 0) > 0)
                            <span class="panel-count" title="{{ $badgeLabel }}">{{ $item[3] }}</span>
                        @endif
                    </a>
                @endforeach
            </section>
        @endforeach
    </nav>
</aside>
<div class="panel-shade d-print-none" data-close-side></div>
