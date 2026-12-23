@extends('layouts.karyawan')

@section('judul', 'Beranda')

@push('head')
<link rel="stylesheet" href="{{ asset('assets/css/dashboard.css') }}?v={{ @filemtime(public_path('assets/css/dashboard.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/css/kantor-3d.css') }}?v={{ @filemtime(public_path('assets/css/kantor-3d.css')) }}">
@if ($pengumumanAktif->isNotEmpty())
<link rel="stylesheet" href="{{ asset('assets/css/pengumuman-dashboard.css') }}?v={{ @filemtime(public_path('assets/css/pengumuman-dashboard.css')) }}">
@endif
@endpush

@section('content')
@php
    $waktuKantor = now('Asia/Makassar');
    $jam = $waktuKantor->hour;
    $salam = ($jam < 5 || $jam >= 19) ? 'malam' : ($jam < 11 ? 'pagi' : ($jam < 15 ? 'siang' : 'sore'));
    $status = $hariIni['status'];
    $presensi = $hariIni['presensi'];
@endphp

<div class="dashboard" data-dashboard-url="{{ route('dashboard') }}">
    <header class="kepala-beranda dashboard-header" data-time="{{ ['pagi' => 0, 'siang' => 1, 'sore' => 2, 'malam' => 3][$salam] }}">
        @include('karyawan.partials.kantor-sungai')
        <div class="dashboard-profile">
            <a class="avatar-link" href="{{ route('profil.edit') }}" aria-label="{{ $lencana ? 'Buka profil. Lencana terbaru '.$lencana['nama'] : 'Buka profil' }}">
                <img src="{{ $karyawan->foto ? route('berkas.profil', $karyawan) : asset('assets/img/no_photo.png') }}"
                 alt="Foto profil" class="rounded-circle dashboard-avatar" width="56" height="56">
                <span class="lencana-avatar" @if (!$lencana) hidden @endif aria-hidden="true"><ion-icon name="{{ $lencana['ikon'] ?? '' }}"></ion-icon></span>
            </a>
            <div class="dashboard-profile-copy">
                <div class="sapaan">Selamat {{ $salam }},</div>
                <h1 class="nama">{{ $karyawan->nama_lengkap }}</h1>
                <div class="meta">{{ $karyawan->jabatan }}{{ $karyawan->departemen ? ' · '.$karyawan->departemen->nama_dept : '' }}</div>
            </div>
        </div>
        <div class="kantor-panel">
            <time><span>{{ $waktuKantor->format('H:i') }}</span> <small>WITA</small></time>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="keluar" aria-label="Keluar">
                <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5M10 12h11m-5-5 5 5-5 5"/>
                </svg>
            </button>
        </form>
    </header>

    @if (count(array_filter(config('pengingat'))) === 3)
        @include('karyawan.partials.pengingat')
    @endif
    @includeWhen($pengumumanAktif->isNotEmpty(), 'karyawan.partials.dashboard-pengumuman')

    <div class="dashboard-layout">
        <div class="dashboard-column">
            <section class="kartu-hari dashboard-card dashboard-attendance" aria-labelledby="judul-presensi">
                <div class="dashboard-heading">
                    <div>
                        <h2 id="judul-presensi">Presensi hari ini</h2>
                        <div class="jam">{{ now()->translatedFormat('l, d F Y') }}</div>
                    </div>
                    <span class="status-chip chip-{{ $status->warna() }}">{{ $status->label() }}</span>
                </div>


                @php
                    $tahan = $hariIni['tahan'];                       // presensi luar kantor yang sedang ditahan (bila ada)
                    $jamMasuk = $presensi?->jam_in ?? $tahan?->jam_in;
                    $jamPulang = $presensi?->jam_out ?? $tahan?->jam_out;
                @endphp
                @if ($presensi || $tahan)
                    <div class="dashboard-times mt-3 text-center">
                        <div class="dashboard-time"><div class="jam"><ion-icon name="enter-outline" aria-hidden="true"></ion-icon> Masuk</div><div class="waktu">{{ \App\Support\Waktu::hm($jamMasuk) }}</div>@if (! $presensi?->jam_in && $tahan?->jam_in)<div style="font-size:11px;color:#b3660d">ditahan</div>@endif</div>
                        <div class="dashboard-time"><div class="jam"><ion-icon name="exit-outline" aria-hidden="true"></ion-icon> Pulang</div><div class="waktu">{{ \App\Support\Waktu::hm($jamPulang) }}</div>@if (! $presensi?->jam_out && $tahan?->jam_out)<div style="font-size:11px;color:#b3660d">ditahan</div>@endif</div>
                    </div>
                    @if ($presensi?->pulang_dibuka_pada && ! $jamPulang && $presensi->pulang_dibuka_pada->isToday())
                        <div class="text-center mt-2" style="font-size:12px;background:#eef3fb;color:#2d5a9e;border-radius:10px;padding:8px 10px">Direksi membuka kembali presensi pulang Anda{{ $presensi->pulang_dibuka_catatan ? ': '.$presensi->pulang_dibuka_catatan : '' }}. Silakan presensi pulang pada waktu pulang sebenarnya.</div>
                    @endif
                    @if ($tahan)
                        <div class="text-center mt-2" style="font-size:12px;background:#fff6e5;color:#8a5a00;border-radius:10px;padding:8px 10px">Presensi dari luar kantor ditahan, menunggu review Direksi. Setelah disetujui, jam presensi Anda tercatat apa adanya.</div>
                    @endif
                    @if ($presensi && $hariIni['terlambat_menit'] > 0)
                        <div class="text-center mt-1" style="font-size:12px;color:#b3660d">Terlambat {{ $hariIni['terlambat_menit'] }} menit</div>
                    @endif
                    @if ($presensi?->adaPulangCepat())
                        <div class="text-center mt-2"><span class="status-chip chip-{{ $presensi->pulang_cepat_status->warna() }}">Pulang lebih awal · {{ $presensi->pulang_cepat_status->label() }}</span></div>
                    @endif
                    @if ($presensi?->adaLembur())
                        <div class="text-center mt-2"><span class="status-chip chip-{{ $presensi->lembur_status->warna() }}">Lembur {{ $presensi->lembur_menit }} mnt · {{ $presensi->lembur_status->label() }}</span></div>
                    @endif
                    @if (! $jamPulang)
                        <div class="garis"></div>
                        @include('karyawan.presensi.gps', ['jenis' => 'pulang'])
                        @if ($tombol['selfie'])
                            <a href="{{ route('presensi.create') }}" class="tombol-hijau merah"><ion-icon name="camera-outline"></ion-icon> Presensi Pulang</a>
                        @endif
                        @if ($tombol['qr'])
                            <a href="{{ route('presensi.qr') }}" class="tombol-hijau merah"><ion-icon name="qr-code-outline"></ion-icon> Pulang dengan QR (tanpa foto)</a>
                        @endif
                    @endif
                @elseif ($status === \App\Enums\StatusHarian::Belum)
                    <div class="garis"></div>
                    @include('karyawan.presensi.gps', ['jenis' => 'masuk'])
                    @if ($tombol['selfie'])
                        <a href="{{ route('presensi.create') }}" class="tombol-hijau"><ion-icon name="camera-outline"></ion-icon> Presensi Masuk</a>
                    @endif
                    @if ($tombol['qr'])
                        <a href="{{ route('presensi.qr') }}" class="tombol-hijau"><ion-icon name="qr-code-outline"></ion-icon> Presensi dengan QR (tanpa foto)</a>
                    @endif
                @elseif ($status === \App\Enums\StatusHarian::Libur)
                    <p class="mb-0 mt-3 text-center text-muted">{{ $hariIni['keterangan'] ?? 'Hari libur' }}. Selamat beristirahat.</p>
                @elseif ($status === \App\Enums\StatusHarian::TanpaJadwal)
                    <p class="mb-0 mt-3 text-center text-muted">Hari ini bukan jadwal kerja Anda.</p>
                @else
                    <p class="mb-0 mt-3 text-center text-muted">Presensi tidak diperlukan hari ini.</p>
                @endif
            </section>

            @if ($hariIni['tugas_luar'] && ! $jamPulang)
                <div class="dashboard-card dashboard-task" style="background:#f4eefb">
                    <div style="font-weight:600;color:#6b3fa0"><ion-icon name="navigate-outline"></ion-icon> Tugas luar hari ini</div>
                    <div style="font-size:13px;margin-top:4px">{{ $hariIni['keterangan'] ?? '' }}. Gunakan selfie di lokasi tugas. Absen langsung tetap memerlukan lokasi di dalam radius kantor.</div>
                </div>
            @endif

            <a href="{{ route('kehadiran') }}" class="dashboard-card dashboard-kehadiran">
                <ion-icon name="people-outline" aria-hidden="true"></ion-icon>
                <span><strong>Kehadiran hari ini</strong><span>Lihat rekan yang sudah atau belum hadir</span></span>
                <ion-icon name="chevron-forward-outline" aria-hidden="true"></ion-icon>
            </a>

            <a href="{{ route('dompet') }}" class="dashboard-card dashboard-dompet">
                <ion-icon name="wallet-outline" aria-hidden="true"></ion-icon>
                <span><strong>Uang Harian <small>Beta</small></strong><span>Saldo dan riwayat bulan ini</span></span>
                <ion-icon name="chevron-forward-outline" aria-hidden="true"></ion-icon>
            </a>

            <section class="dashboard-card dashboard-summary" aria-labelledby="judul-ringkasan">
                <div class="dashboard-heading">
                    <div>
                        <h2 id="judul-ringkasan">Ringkasan presensi</h2>
                        <p class="dashboard-muted">{{ now()->translatedFormat('F Y') }}</p>
                    </div>
                </div>
                @include('karyawan.partials.grafik-presensi')
            </section>

            @include('karyawan.partials.dashboard-achievement')

            <a href="{{ route('izin.index') }}" class="dashboard-card dashboard-leave-card">
                <div class="dashboard-leave-icon"><ion-icon name="calendar-clear-outline" aria-hidden="true"></ion-icon></div>
                <div class="dashboard-leave-copy">
                    <h2>Sisa cuti {{ now()->year }}</h2>
                    @php $jatahTahunan = $karyawan->jatahCutiTahunan(); @endphp
                    @if ($jatahTahunan > 0)
                        <progress class="saldo-gerak" aria-label="Sisa cuti tahunan" max="{{ $jatahTahunan }}" value="{{ $sisaCuti }}"></progress>
                    @endif
                    <p class="dashboard-muted">{{ $menunggu > 0 ? $menunggu.' pengajuan menunggu persetujuan' : 'Tidak ada pengajuan menunggu' }}</p>
                </div>
                <div class="dashboard-leave-count">{{ $sisaCuti }}<small> hari</small></div>
                <ion-icon name="chevron-forward-outline" class="dashboard-arrow" aria-hidden="true"></ion-icon>
            </a>
        </div>

        <div class="dashboard-column">
            <section class="dashboard-card dashboard-verse" data-dashboard-feed="ayat" aria-labelledby="judul-ayat">
                <div class="dashboard-heading">
                    <div class="dashboard-section-title">
                        <span class="dashboard-feature-icon"><ion-icon name="book-outline" aria-hidden="true"></ion-icon></span>
                        <h2 id="judul-ayat">Ayat hari ini</h2>
                    </div>
                </div>
                <div class="dashboard-feed-area" data-feed-area aria-busy="false">
                    <div class="dashboard-feed-skeleton dashboard-verse-skeleton" data-feed-skeleton aria-hidden="true">
                        <span></span><span></span><span></span><span></span>
                    </div>
                    <div data-feed-content hidden>
                        <p class="dashboard-arabic" lang="ar" dir="rtl" data-ayat-arab></p>
                        <blockquote class="dashboard-translation" data-ayat-translation></blockquote>
                        <p class="dashboard-verse-reference" data-ayat-reference></p>
                    </div>
                    <div class="dashboard-feed-state" data-feed-error hidden>
                        <p>Ayat belum dapat dimuat.</p>
                        <button type="button" data-feed-retry class="dashboard-retry">Coba lagi <ion-icon name="refresh-outline" aria-hidden="true"></ion-icon></button>
                    </div>
                    <p class="dashboard-feed-status" data-feed-status role="status"></p>
                </div>
                <div class="dashboard-feed-credit">Sumber: Al Quran Cloud</div>
            </section>

            <section class="dashboard-card dashboard-news" data-dashboard-feed="berita" aria-labelledby="judul-berita">
                <div class="dashboard-heading">
                    <div class="dashboard-section-title">
                        <span class="dashboard-feature-icon"><ion-icon name="newspaper-outline" aria-hidden="true"></ion-icon></span>
                        <h2 id="judul-berita">Berita terkini</h2>
                    </div>
                </div>
                <div class="dashboard-categories" role="group" aria-label="Kategori berita">
                    <button type="button" data-kategori="ekonomi" aria-pressed="true">Ekonomi</button>
                    <button type="button" data-kategori="syariah" aria-pressed="false">Syariah</button>
                </div>
                <div class="dashboard-feed-area" data-feed-area aria-busy="false">
                    <div class="dashboard-feed-skeleton dashboard-news-skeleton" data-feed-skeleton aria-hidden="true">
                        <div><span></span><span></span></div>
                        <div><span></span><span></span></div>
                        <div><span></span><span></span></div>
                    </div>
                    <ul class="dashboard-news-list" data-feed-content hidden></ul>
                    <div class="dashboard-feed-state" data-feed-error hidden>
                        <p>Berita belum dapat dimuat.</p>
                        <button type="button" data-feed-retry class="dashboard-retry">Coba lagi <ion-icon name="refresh-outline" aria-hidden="true"></ion-icon></button>
                    </div>
                    <p class="dashboard-feed-status" data-feed-status role="status"></p>
                </div>
                <div class="dashboard-feed-credit">Sumber: API Berita Indonesia</div>
            </section>
        </div>
        <section class="dashboard-card dashboard-history" aria-labelledby="judul-riwayat">
            <div class="dashboard-heading">
                <h2 id="judul-riwayat">7 presensi terakhir</h2>
                <a href="{{ route('histori') }}" class="dashboard-text-link">Lihat semua <ion-icon name="chevron-forward-outline" aria-hidden="true"></ion-icon></a>
            </div>
            <div class="dashboard-history-list">
                @forelse ($riwayat as $r)
                    <div class="baris-riwayat">
                        <div class="dashboard-history-copy">
                            <div class="tgl">{{ $r['tanggal']->translatedFormat('D, d M') }}</div>
                            <div class="jam">{{ \App\Support\Waktu::hm($r['jam_in']) }} – {{ \App\Support\Waktu::hm($r['jam_out']) }}</div>
                        </div>
                        <span class="status-chip chip-{{ $r['status']->warna() }}">{{ $r['terlambat_menit'] > 0 ? '+'.$r['terlambat_menit'].' mnt' : $r['status']->label() }}</span>
                    </div>
                @empty
                    <div class="kosong">Belum ada presensi bulan ini.</div>
                @endforelse
            </div>
        </section>
    </div>
    <noscript><p class="dashboard-card dashboard-muted">Aktifkan JavaScript untuk menampilkan ayat dan berita terbaru.</p>
        <style>.dashboard-feed-skeleton { display: none !important; }</style>
    </noscript>
</div>
@includeIf('partials.pengingat-keamanan')
@endsection

@push('scripts')
<script src="{{ asset('assets/js/konten-terlihat.js') }}?v={{ @filemtime(public_path('assets/js/konten-terlihat.js')) }}" defer></script>
<script src="{{ asset('assets/js/kantor-3d.js') }}?v={{ @filemtime(public_path('assets/js/kantor-3d.js')) }}" defer></script>
<script src="{{ asset('assets/js/dashboard.js') }}?v={{ @filemtime(public_path('assets/js/dashboard.js')) }}" defer></script>
@endpush
