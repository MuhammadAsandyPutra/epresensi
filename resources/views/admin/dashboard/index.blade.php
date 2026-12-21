@extends('layouts.admin')

@section('judul', 'Dashboard')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-dashboard.css') }}?v={{ @filemtime(public_path('assets/css/admin-dashboard.css')) }}">
@endpush

@section('content')
@php
    $pengguna = auth('user')->user();
    $namaDepan = str($pengguna->name)->squish()->before(' ');
    $sekarang = now();
    $sapaan = match (true) {
        $sekarang->hour < 4 => 'malam',
        $sekarang->hour < 11 => 'pagi',
        $sekarang->hour < 15 => 'siang',
        $sekarang->hour < 18 => 'sore',
        default => 'malam',
    };
    $statistik = [
        ['Karyawan aktif', $total, 'ti-users', 'mint', $pengguna->penerimaInfo() ? route('panel.karyawan.index') : null],
        ['Hadir hari ini', $hadir, 'ti-user-check', 'biru', route('panel.monitoring')],
        ['Terlambat', $terlambat, 'ti-clock', 'jingga', route('panel.monitoring')],
        ['Izin, sakit, cuti', $izin, 'ti-calendar-event', 'ungu', route('panel.pengajuan.index')],
    ];
    $maksimum = (int) $grafik->max('jumlah');
    $langkah = max(1, (int) ceil($maksimum / 4));
@endphp

<div class="dash">
    <section class="dash-welcome" aria-labelledby="dash-sapaan">
        <time datetime="{{ $sekarang->toDateString() }}">
            <i class="ti ti-calendar" aria-hidden="true"></i>{{ $sekarang->translatedFormat('l, d F Y') }}
        </time>
        <h2 id="dash-sapaan">Selamat {{ $sapaan }}, {{ $namaDepan }}!</h2>
        <a href="{{ route('panel.pengajuan.index', ['status' => 0]) }}">
            <span><strong>{{ $menunggu }}</strong> pengajuan menunggu keputusan</span>
            <i class="ti ti-arrow-right" aria-hidden="true"></i>
        </a>
    </section>

    <div class="dash-stats">
        @foreach ($statistik as [$label, $nilai, $ikon, $warna, $url])
            <div class="card dash-stat">
                <span class="dash-icon dash-{{ $warna }}"><i class="ti {{ $ikon }}" aria-hidden="true"></i></span>
                @if ($url)
                    <a href="{{ $url }}" class="stretched-link">
                        {{ $label }}<strong>{{ $nilai }}</strong>
                        <i class="ti ti-arrow-up-right" aria-hidden="true"></i>
                    </a>
                @else
                    <span>{{ $label }}<strong>{{ $nilai }}</strong></span>
                @endif
            </div>
        @endforeach
    </div>

    @if ($perluReview > 0)
        <div class="alert alert-warning mb-0" role="alert">
            <i class="ti ti-alert-triangle me-1" aria-hidden="true"></i>
            {{ $perluReview }} presensi 7 hari terakhir ditandai <strong>perlu review</strong> (akurasi GPS rendah atau koordinat berulang). Periksa di <a href="{{ route('panel.monitoring') }}">Monitoring</a>.
        </div>
    @endif

    <div class="dash-overview">
        <section class="card dash-trend" aria-labelledby="dash-tren">
            <div class="dash-head">
                <h3 class="card-title" id="dash-tren">Tren kehadiran</h3>
                <span class="dash-period"><i class="ti ti-calendar-week" aria-hidden="true"></i>7 hari terakhir</span>
            </div>
            <div class="dash-chart">
                <div class="dash-grid" aria-hidden="true">
                    @foreach (range(4, 0) as $tingkat)
                        <div><span>{{ $tingkat * $langkah }}</span></div>
                    @endforeach
                </div>
                @if (!$maksimum)
                    <p class="dash-no-data">Belum ada presensi dalam 7 hari terakhir.</p>
                @endif
                @foreach ($grafik as $hari)
                    @php $tanggal = $sekarang->copy()->subDays($loop->remaining); @endphp
                    <a href="{{ route('panel.monitoring', ['tanggal' => $tanggal->toDateString()]) }}"
                       class="dash-day" @if ($loop->last) aria-current="date" @endif
                       aria-label="Monitoring {{ $tanggal->translatedFormat('l, d F Y') }}, {{ $hari['jumlah'] }} hadir">
                        <span class="dash-bar" style="height: {{ $hari['jumlah'] / (4 * $langkah) * 100 }}%">
                            <strong>{{ $hari['jumlah'] }}</strong>
                        </span>
                        <time datetime="{{ $tanggal->toDateString() }}">
                            {{ $tanggal->translatedFormat('D') }}
                            <span>{{ $tanggal->format('d') }}</span>
                        </time>
                    </a>
                @endforeach
            </div>
        </section>

        <section class="card dash-pending" aria-labelledby="dash-belum">
            <div class="dash-head">
                <h3 class="card-title" id="dash-belum">
                    Belum presensi <span class="visually-hidden">hari ini</span>
                    <span class="dash-count">{{ $belum->count() }}</span>
                </h3>
                <a href="{{ route('panel.monitoring') }}" class="dash-more" aria-label="Lihat semua di Monitoring Presensi">
                    Lihat semua <i class="ti ti-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
            @if ($belum->isNotEmpty())
                <ul class="dash-names" tabindex="0" aria-labelledby="dash-belum">
                    @foreach ($belum as $baris)
                        @php
                            $karyawan = $baris['karyawan'];
                            $inisial = str($karyawan->nama_lengkap)->squish()->explode(' ')->take(2)
                                ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))->join('');
                        @endphp
                        <li>
                            <span aria-hidden="true" class="dash-initial">{{ $inisial }}</span>
                            <div>
                                <strong>{{ $karyawan->nama_lengkap }}</strong>
                                <span class="dash-dept">{{ $karyawan->departemen?->nama_dept }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="dash-empty">
                    <i class="ti ti-circle-check" aria-hidden="true"></i>
                    <span>{{ $total ? 'Semua karyawan sudah presensi atau tidak berjadwal.' : 'Belum ada karyawan aktif.' }}</span>
                </div>
            @endif
        </section>
    </div>

    <div class="dash-rankings">
        @foreach ([['KPI tertinggi bulan ini', $kpiTerbaik], ['KPI perlu perhatian', $kpiTerendah]] as [$judul, $daftar])
            <section class="card dash-ranking" aria-labelledby="dash-kpi-{{ $loop->index }}">
                <div class="dash-head">
                    <h3 class="card-title" id="dash-kpi-{{ $loop->index }}">{{ $judul }}</h3>
                    <a href="{{ route('panel.kpi') }}" class="dash-more" aria-label="Lihat semua KPI karyawan">
                        Lihat semua <i class="ti ti-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
                @if ($daftar->isNotEmpty())
                    <ol class="dash-scores">
                        @foreach ($daftar as $hasil)
                            <li>
                                <span class="dash-rank" aria-hidden="true">{{ $loop->iteration }}</span>
                                <div>
                                    <a href="{{ route('panel.kpi.show', $hasil->karyawan) }}">{{ $hasil->karyawan->nama_lengkap }}</a>
                                    <span class="dash-dept">{{ $hasil->karyawan->departemen?->nama_dept }}</span>
                                </div>
                                <span class="dash-rating dash-rating-{{ $hasil->kategori->warna() }}">{{ $hasil->kategori->label() }}</span>
                                <strong>{{ number_format($hasil->skor, 1, ',', '.') }}</strong>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <div class="dash-empty">Belum ada data KPI bulan ini.</div>
                @endif
            </section>
        @endforeach
    </div>
</div>
@endsection
