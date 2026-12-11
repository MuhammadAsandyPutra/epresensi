{{-- Menu bawah portal karyawan. Tombol di tengah = presensi (QR atau kamera). --}}
<div class="appBottomMenu">
    <a href="{{ route('dashboard') }}" class="item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
        <div class="col"><ion-icon name="home-outline"></ion-icon><strong>Beranda</strong></div>
    </a>
    <a href="{{ route('histori') }}" class="item {{ request()->routeIs('histori') ? 'active' : '' }}">
        <div class="col"><ion-icon name="receipt-outline"></ion-icon><strong>Riwayat</strong></div>
    </a>
    {{-- Tombol tengah = presensi: karyawan biasa memindai QR, karyawan lapangan memakai selfie. --}}
    @if ($tombolPresensi['qr'] ?? false)
        <a href="{{ route('presensi.qr') }}" class="item">
            <div class="col"><div class="action-button large"><ion-icon name="qr-code"></ion-icon></div></div>
        </a>
    @else
        <a href="{{ route('presensi.create') }}" class="item">
            <div class="col"><div class="action-button large"><ion-icon name="camera"></ion-icon></div></div>
        </a>
    @endif
    <a href="{{ route('izin.index') }}" class="item {{ request()->routeIs('izin.*') ? 'active' : '' }}">
        <div class="col"><ion-icon name="calendar-outline"></ion-icon>
            @if (($notifPengajuan ?? 0) > 0)
                <span class="badge badge-danger" style="position:absolute;top:3px;right:12px;font-size:10px" aria-label="{{ $notifPengajuan }} keputusan belum dibaca">{{ min(99, $notifPengajuan) }}</span>
            @endif
            <strong>Pengajuan</strong></div>
    </a>
    <a href="{{ route('profil.edit') }}" class="item {{ request()->routeIs('profil.*') ? 'active' : '' }}">
        <div class="col"><ion-icon name="person-outline"></ion-icon><strong>Profil</strong></div>
    </a>
</div>
