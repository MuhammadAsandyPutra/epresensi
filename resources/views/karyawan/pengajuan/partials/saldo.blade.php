<section class="leave-hero">
    <div class="leave-overline">E-PRESENSI BPRS</div>
    <h1>Pusat Pengajuan</h1>
    <div class="leave-balance">
        <div>
            <span>Sisa cuti tahunan {{ $tahun }}</span>
            <strong>{{ max(0, $rincian['sisa']) }} <small>hari tersedia</small></strong>
            <progress max="{{ max(1, $rincian['jatah']) }}" value="{{ min($rincian['jatah'], max(0, $rincian['sisa'])) }}" aria-label="Sisa cuti tahunan"></progress>
        </div>
        <div class="leave-balance-meta">
            <div>Terpakai/dipesan <b>{{ $rincian['terpakai'] }} hari</b></div>
            <div>Sisa jatah {{ $tahun + 1 }} <b>{{ max(0, $rincianDepan['sisa']) }} hari</b></div>
        </div>
    </div>
</section>
<nav class="leave-tabs" aria-label="Pusat pengajuan">
    <a href="{{ route('izin.index') }}" class="{{ request()->routeIs('izin.index') ? 'active' : '' }}">Riwayat pengajuan</a>
    <a href="{{ route('izin.create') }}" class="{{ request()->routeIs('izin.create') ? 'active' : '' }}">Pengajuan baru</a>
</nav>
