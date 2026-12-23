@push('head')
<link rel="stylesheet" href="{{ asset('assets/css/rekap-tunjangan.css') }}?v={{ filemtime(public_path('assets/css/rekap-tunjangan.css')) }}">
@endpush
<div class="rt-summary">
    <section>
        <span>Jumlah tunjangan</span>
        <strong>{{ $rp($total['total']) }}</strong>
        <small>{{ $total['pegawai'] }} karyawan · 1–{{ $akhir->translatedFormat('d F Y') }}</small>
    </section>
    <section>
        <span>Uang makan</span>
        <strong>{{ $rp($total['makan']) }}</strong>
        <small>{{ $total['penuh'] }} hari × Rp30.000</small>
    </section>
    <section>
        <span>Transport</span>
        <strong>{{ $rp($total['transport']) }}</strong>
        <small>{{ $total['hari_transport'] }} hari × Rp20.000</small>
    </section>
    <section>
        <span>Nominal bulanan</span>
        <strong>{{ $rp($total['tetap']) }}</strong>
        <small>{{ $total['orang_tetap'] }} karyawan · tambahan dan tetap</small>
    </section>
    <section>
        <span>Terlambat di kantor</span>
        <strong>{{ $total['telat'] }} hari</strong>
        <small>Tidak mendapat uang makan</small>
    </section>
</div>
<div class="rt-box rt-flex rt-handoff">
    <div>
        <strong><span class="rt-dot {{ $siap ? 'ready' : '' }}"></span>{{ $siap ? 'Rekap akhir bulan' : 'Rekap sementara' }}</strong>
        <div class="rt-note">
            @if (! $siap)
                Dokumen untuk akuntansi tersedia bagi HR mulai {{ $tutup->translatedFormat('d F Y') }}.
            @elseif (! $hr)
                Hanya HR yang dapat mengunduh atau mencetak laporan akuntansi.
            @else
                Periksa masa kerja, jadwal, dan koreksi presensi sebelum menyerahkan laporan ke akuntansi.
            @endif
        </div>
    </div>
    @if ($siap && $hr && $total['pegawai'])
        <div class="rt-actions">
            <a class="btn" href="{{ route('panel.dompet.ekspor', ['format'=>'cetak'] + $ekspor) }}" target="_blank" rel="noopener">Cetak / PDF</a>
            <a class="btn btn-primary" href="{{ route('panel.dompet.ekspor', ['format'=>'excel'] + $ekspor) }}">Unduh Excel</a>
        </div>
    @endif
</div>
<p class="rt-note rt-flag">
    <strong>Dasar rekap</strong> · Tunjangan dihitung setelah presensi masuk pada hari kerja.
    Tugas luar tidak dihitung terlambat. Skema mobil kantor dan tetap bulanan mendapat uang makan tanpa transport. Izin, sakit, cuti, alpa, dan libur bernilai Rp0.
    Nominal bulanan dihitung penuh sejak awal bulan dan tidak bergantung pada kehadiran.
    @if ($total['tanpa'])
        {{ $total['tanpa'] }} hari kerja tanpa presensi masuk tidak dihitung.
    @endif
</p>
