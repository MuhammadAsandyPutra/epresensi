@extends('layouts.admin')
@section('judul', 'Rekap Tunjangan')
@section('content')
<div class="rt">
    <form class="rt-box rt-filters" method="get" action="{{ route('panel.dompet.index') }}">
        <input type="hidden" name="grup" value="{{ $grup }}">
        <label>Periode
            <input name="bulan" class="form-control" type="month" required max="{{ now()->format('Y-m') }}" value="{{ $filter['bulan'] }}">
        </label>
        <label>Cabang
            <select class="form-select" name="cabang">
                <option value="">Semua cabang</option>
                @foreach ($cabang as $c)
                    <option value="{{ $c->kode_cabang }}" @selected(($filter['cabang']??'') === $c->kode_cabang)>{{ $c->nama_cabang }}</option>
                @endforeach
            </select>
        </label>
        <label>Departemen
            <select class="form-select" name="departemen">
                <option value="">Semua departemen</option>
                @foreach ($departemen as $d)
                    <option value="{{ $d->kode_dept }}" @selected(($filter['departemen']??'') === $d->kode_dept)>{{ $d->nama_dept }}</option>
                @endforeach
            </select>
        </label>
        <label>Status akun
            <select class="form-select" name="status">
                @foreach (['aktif'=>'Aktif','nonaktif'=>'Nonaktif','semua'=>'Semua status'] as $value=>$label)
                    <option value="{{ $value }}" @selected($filter['status']===$value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Nama atau NIK
            <input name="cari" class="form-control" type="search" maxlength="100" value="{{ $filter['cari']??'' }}" placeholder="Cari karyawan">
        </label>
        <div class="rt-actions">
            <button class="btn btn-primary">Terapkan</button>
            <a class="btn" href="{{ route('panel.dompet.index') }}">Reset</a>
        </div>
    </form>

    <div class="rt-flex mt-3">
        <span class="rt-note">Atur karyawan dengan fasilitas mobil, tambahan bulanan, atau nominal tetap.</span>
        <a class="btn" href="{{ route('panel.dompet.skema.index') }}">Skema uang harian</a>
    </div>

    @include('admin.dompet.ringkasan')

    <div class="rt-box rt-list">
        <div class="rt-flex">
            <div>
                <h2>{{ $awal->translatedFormat('F Y') }}</h2>
                <span class="rt-note">{{ $daftar->total() }} {{ $grup }} · Total mencakup semua halaman</span>
            </div>
            <nav aria-label="Kelompok rekap" class="rt-tabs">
                @foreach (['karyawan','cabang','departemen'] as $jenis)
                    <a href="{{ route('panel.dompet.index', ['grup'=>$jenis]+$filter) }}" @if($jenis===$grup) aria-current="page" @endif>{{ ucfirst($jenis) }}</a>
                @endforeach
            </nav>
        </div>
        <div class="rt-scroll" tabindex="0">
            <table>
                <thead><tr>
                    <th>{{ ucfirst($grup) }}</th>
                    <th>{{ $grup==='karyawan' ? 'Unit kerja' : 'Karyawan' }}</th>
                    <th>Hari hadir</th><th>Terlambat</th><th>Hari makan</th><th>Makan</th><th>Transport</th><th>Bulanan</th><th>Total</th>
                </tr></thead>
                <tbody>
                @forelse ($daftar as $r)
                    <tr>
                        @if ($grup==='karyawan')
                            <td><a href="{{ route('panel.dompet.show',['karyawan'=>$r['nik']]+$filter) }}">{{ $r['nama'] }}</a>
                                <small>{{ $r['nik'] }} @unless ($r['aktif']) · Nonaktif @endunless
                                @unless ($r['skema']->harian()) · {{ $r['skema']->jenis->label() }} @endunless</small></td>
                            <td class="rt-unit">{{ $r['cabang'] }}<small>{{ $r['departemen'] }}</small></td>
                        @else
                            <td>
                                @if ($r['kode'] !== null)
                                    <a href="{{ route('panel.dompet.index',['grup'=>'karyawan',$grup=>$r['kode']]+$filter) }}">{{ $r['nama'] }}</a>
                                    <small>{{ $r['kode'] }}</small>
                                @else
                                    {{ $r['nama'] }}
                                @endif
                            </td>
                            <td>{{ $r['pegawai'] }}</td>
                        @endif
                        <td>{{ $r['jumlah'] }}</td>
                        <td>@if ($r['telat'])<span class="rt-late">{{ $r['telat'] }}</span>@else 0 @endif</td>
                        <td>{{ $r['penuh'] }}</td>
                        <td>{{ $rp($r['makan']) }}</td><td>{{ $rp($r['transport']) }}</td><td>{{ $rp($r['tetap']) }}</td>
                        <td><strong>{{ $rp($r['total']) }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="9">Tidak ada karyawan yang sesuai dengan filter ini.</td></tr>
                @endforelse
                </tbody>
                @if ($daftar->total())
                <tfoot><tr>
                    <td colspan="2">Total · {{ $total['pegawai'] }} karyawan</td>
                    <td>{{ $total['jumlah'] }}</td><td>{{ $total['telat'] }}</td><td>{{ $total['penuh'] }}</td>
                    <td>{{ $rp($total['makan']) }}</td><td>{{ $rp($total['transport']) }}</td><td>{{ $rp($total['tetap']) }}</td><td>{{ $rp($total['total']) }}</td>
                </tr></tfoot>
                @endif
            </table>
        </div>
        @if ($daftar->hasPages())<div class="p-3">{{ $daftar->links() }}</div>@endif
    </div>
    <p class="rt-note mt-3">@include('partials.dompet-beta') Pengelompokan menggunakan cabang utama, departemen, dan status akun saat ini.</p>
</div>
@endsection
