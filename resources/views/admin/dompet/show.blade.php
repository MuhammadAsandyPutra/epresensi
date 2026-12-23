@extends('layouts.admin')
@section('judul', 'Rincian Uang Harian')
@section('content')
<div class="rt">
    <div class="rt-flex mb-3">
        <div><h2>{{ $karyawan->nama_lengkap }} @unless ($karyawan->aktif) · Nonaktif @endunless</h2>
        <span class="rt-note">{{ $karyawan->nik }} · {{ $karyawan->cabang?->nama_cabang }} · {{ $karyawan->departemen?->nama_dept }}</span></div>
        <div class="rt-actions">
            <a class="btn" href="{{ route('panel.dompet.skema.edit', $karyawan) }}">{{ $hr ? 'Atur skema' : 'Lihat skema' }}</a>
            <a class="btn" href="{{ route('panel.dompet.index',$filter) }}">← Kembali ke rekap</a>
        </div>
    </div>
    <p class="rt-note">Skema {{ $awal->translatedFormat('F Y') }}: <strong>{{ $saldo['skema']->ringkas() }}</strong></p>
    @include('admin.dompet.ringkasan')
    <div class="rt-box rt-list">
        <div class="rt-flex"><h2>Riwayat · {{ $awal->translatedFormat('F Y') }}</h2><span class="rt-note">Jam masuk dalam WITA</span></div>
        <div class="rt-scroll" tabindex="0">
            <table>
                <thead><tr><th>Tanggal</th><th>Masuk</th><th>Keterangan</th><th>Makan</th><th>Transport</th><th>Total</th></tr></thead>
                <tbody>
                    @foreach ($saldo['harian'] as $r)
                        <tr>
                            <td>{{ $r['tanggal']->translatedFormat('l, d M') }}</td>
                            <td>{{ $r['masuk'] }}</td>
                            <td class="rt-unit"><span @class(['rt-late'=>$r['jenis']==='telat'])>{{ $r['status'] }}</span></td>
                            <td>{{ $rp($r['makan']) }}</td><td>{{ $rp($r['transport']) }}</td><td><strong>{{ $rp($r['total']) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                @if ($saldo['tetap'])
                    <tr><td colspan="5">{{ $saldo['skema']->harian() ? 'Tambahan tetap per bulan' : 'Tetap bulanan' }}</td><td>{{ $rp($saldo['tetap']) }}</td></tr>
                @endif
                <tr><td colspan="3">Total bulan ini</td><td>{{ $rp($saldo['makan']) }}</td><td>{{ $rp($saldo['transport']) }}</td><td>{{ $rp($saldo['total']) }}</td></tr></tfoot>
            </table>
        </div>
    </div>
    <p class="rt-note mt-3">@include('partials.dompet-beta')</p>
</div>
@endsection
