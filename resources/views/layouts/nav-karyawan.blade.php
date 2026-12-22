@php
    $pakaiQr = request()->routeIs('presensi.qr') || (!request()->routeIs('presensi.create') && ($tombolPresensi['qr'] ?? false));
    $menuBawah = [
        ['dashboard', 'dashboard', 'home', 'Beranda'],
        ['histori', 'histori', 'receipt', 'Riwayat'],
        [$pakaiQr ? 'presensi.qr' : 'presensi.create', 'presensi.*', $pakaiQr ? 'qr-code' : 'camera', $pakaiQr ? 'Presensi QR' : 'Presensi foto'],
        ['izin.index', 'izin.*', 'calendar', 'Pengajuan'],
        ['profil.edit', 'profil.*', 'person', 'Profil'],
    ];
@endphp
<nav class="appBottomMenu" aria-label="Menu utama karyawan">
    @foreach ($menuBawah as [$rute, $pola, $ikon, $label])
        @php
            $aktif = request()->routeIs($pola);
            $tengah = $pola === 'presensi.*';
        @endphp
        <a href="{{ route($rute) }}" @class(['item', 'active' => $aktif, 'nav-presensi' => $tengah])
           @if ($aktif) aria-current="page" @endif @if ($tengah) aria-label="{{ $label }}" @endif>
            <div class="col">
                @if ($tengah)
                    <div class="action-button large"><ion-icon name="{{ $ikon }}" aria-hidden="true"></ion-icon></div>
                @else
                    <span class="nav-ikon">
                        <ion-icon name="{{ $aktif ? $ikon : $ikon.'-outline' }}" aria-hidden="true"></ion-icon>
                        @if ($rute === 'izin.index' && ($notifPengajuan ?? 0) > 0)
                            <span class="badge badge-danger" aria-label="{{ $notifPengajuan }} keputusan belum dibaca">{{ min(99, $notifPengajuan) }}</span>
                        @endif
                    </span>
                    <strong>{{ $label }}</strong>
                @endif
            </div>
        </a>
    @endforeach
</nav>
