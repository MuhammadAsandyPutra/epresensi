@extends('layouts.admin')
@section('judul', 'Skema Uang Harian')
@push('head')
<link rel="stylesheet" href="{{ asset('assets/css/rekap-tunjangan.css') }}?v={{ filemtime(public_path('assets/css/rekap-tunjangan.css')) }}">
@endpush
@section('content')
@php $hr = auth('user')->user()->isHr(); @endphp
<div class="rt">
    <div class="rt-flex mb-3">
        <span class="rt-note">Skema yang berlaku pada {{ now()->translatedFormat('F Y') }}. Karyawan yang belum diatur memakai uang harian biasa.</span>
        <a class="btn" href="{{ route('panel.dompet.index') }}">← Kembali ke rekap</a>
    </div>
    <div class="rt-box rt-list">
        <div class="rt-flex">
            <nav aria-label="Jenis skema" class="rt-tabs">
                <a href="{{ route('panel.dompet.skema.index', ['cari' => $filter['cari'] ?? null]) }}" @if (! isset($filter['jenis'])) aria-current="page" @endif>Semua ({{ $total }})</a>
                @foreach (\App\Enums\JenisSkema::cases() as $j)
                    <a href="{{ route('panel.dompet.skema.index', ['jenis' => $j->value, 'cari' => $filter['cari'] ?? null]) }}" @if (($filter['jenis'] ?? null) === $j->value) aria-current="page" @endif>{{ $j->label() }} ({{ $jumlah[$j->value] ?? 0 }})</a>
                @endforeach
            </nav>
            <form method="get" class="rt-actions" action="{{ route('panel.dompet.skema.index') }}">
                @isset ($filter['jenis'])<input type="hidden" name="jenis" value="{{ $filter['jenis'] }}">@endisset
                <input class="form-control w-auto" type="search" name="cari" maxlength="100" value="{{ $filter['cari'] ?? '' }}" placeholder="Nama atau NIK" aria-label="Nama atau NIK">
                <button class="btn">Cari</button>
            </form>
        </div>
        <div class="rt-scroll" tabindex="0">
            <table>
                <thead><tr><th>Karyawan</th><th class="rt-unit">Cabang</th><th class="rt-unit">Skema</th><th></th></tr></thead>
                <tbody>
                @forelse ($baris as $b)
                    <tr>
                        <td><strong>{{ $b['karyawan']->nama_lengkap }}</strong><small>{{ $b['karyawan']->nik }}{{ $b['karyawan']->jabatan ? ' · '.$b['karyawan']->jabatan : '' }}</small></td>
                        <td class="rt-unit">{{ $b['karyawan']->cabang?->nama_cabang ?? '—' }}</td>
                        <td class="rt-unit">{{ $b['skema']->ringkas() }}
                            @if ($b['berikut'])<small>Mulai {{ \Illuminate\Support\Carbon::createFromFormat('!Y-m', $b['berikut']->berlaku_mulai)->translatedFormat('F Y') }}: {{ $b['berikut']->ringkas() }}</small>@endif
                        </td>
                        <td><a href="{{ route('panel.dompet.skema.edit', $b['karyawan']) }}" aria-label="{{ $hr ? 'Atur' : 'Lihat' }} skema {{ $b['karyawan']->nama_lengkap }}">{{ $hr ? 'Atur' : 'Lihat' }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4">Tidak ada karyawan yang sesuai.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
