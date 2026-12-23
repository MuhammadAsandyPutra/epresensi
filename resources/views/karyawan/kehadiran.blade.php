@extends('layouts.karyawan')
@section('judul', 'Kehadiran Hari Ini')
@section('header', 'Kehadiran Hari Ini')
@push('head')
<link rel="stylesheet" href="{{ asset('assets/css/kehadiran.css') }}?v={{ @filemtime(public_path('assets/css/kehadiran.css')) }}">
@endpush

@section('content')
@php
    $wajib = $jumlah['sudah'] + $jumlah['belum'];
    $kelompok = ['sudah' => 'Sudah hadir', 'belum' => 'Belum hadir', 'bebas' => 'Tidak bertugas'];
@endphp
<main id="kehadiran">
    <section class="kh-hero">
        <h1>{{ $cabang ?? 'Cabang belum diatur' }}</h1>
        <p>{{ now()->translatedFormat('l, d F Y') }} · {{ now()->format('H:i') }} WITA</p>
        @if ($wajib)
            <strong>{{ $jumlah['sudah'] }} <span>dari {{ $wajib }} karyawan sudah hadir</span></strong>
            <progress max="{{ $wajib }}" value="{{ $jumlah['sudah'] }}" aria-label="Karyawan yang sudah hadir"></progress>
        @else
            <strong><span>{{ $libur ? 'Libur: '.$libur : 'Tidak ada jadwal kerja hari ini' }}</span></strong>
        @endif
    </section>

    @if ($wajib)
        <div class="kh-alat" hidden>
            <div class="kh-tab" role="group" aria-label="Filter kehadiran">
                @foreach (['semua' => 'Semua', 'sudah' => 'Sudah', 'belum' => 'Belum'] as $kunci => $label)
                    <button type="button" data-tab="{{ $kunci }}" aria-pressed="{{ $kunci === 'semua' ? 'true' : 'false' }}">{{ $label }} <b>{{ $kunci === 'semua' ? $orang->count() : $jumlah[$kunci] }}</b></button>
                @endforeach
            </div>
            <input type="search" id="kh-cari" placeholder="Cari nama rekan" aria-label="Cari nama rekan" autocomplete="off">
        </div>

        @foreach ($kelompok as $kunci => $judul)
            @continue(! $jumlah[$kunci])
            <section class="kh-kelompok" data-kelompok="{{ $kunci }}">
                <h2>{{ $judul }} <span>{{ $jumlah[$kunci] }}</span></h2>
                <ul>
                    @foreach ($orang->where('kelompok', $kunci) as $o)
                        <li data-nama="{{ mb_strtolower($o['nama']) }}">
                            <span class="kh-inisial" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($o['nama']), 0, 1)) }}</span>
                            <div>
                                <b>{{ $o['nama'] }}@if ($o['saya']) <em>Anda</em>@endif</b>
                                @if ($o['jabatan'])<small>{{ $o['jabatan'] }}</small>@endif
                            </div>
                            @if ($o['tugas_luar'])<span class="status-chip chip-purple">Tugas luar</span>@endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
        <p id="kh-kosong" role="status" hidden>Tidak ada nama yang sesuai.</p>
        <p class="kh-catatan">Tarik layar ke bawah untuk memperbarui. Presensi luar kantor muncul setelah disetujui Direksi.</p>
    @endif
</main>
@endsection

@push('scripts')
<script defer src="{{ asset('assets/js/kehadiran.js') }}?v={{ @filemtime(public_path('assets/js/kehadiran.js')) }}"></script>
@endpush
