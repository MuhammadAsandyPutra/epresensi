@extends('layouts.admin')

@section('judul', 'Pengumuman')
@section('aksi')<a href="{{ route('panel.pengumuman.create') }}" class="btn btn-primary" aria-label="Tambah Pengumuman"><i class="ti ti-plus me-1" aria-hidden="true"></i>Tambah<span class="d-none d-sm-inline ms-1">Pengumuman</span></a>@endsection

@push('head')
<style>
    .skeleton-page-content > .alert-success { color: var(--tblr-primary); }
    .daftar-pengumuman .badge.bg-green-lt { color: var(--tblr-primary) !important; }
    .daftar-pengumuman .badge.bg-blue-lt { color: #174883 !important; }
    .daftar-pengumuman .badge.bg-red-lt { color: #982c25 !important; }
    .daftar-pengumuman .isi-pengumuman details summary { color: var(--tblr-primary); cursor: pointer; }
    .daftar-pengumuman .pesan-lengkap { white-space: pre-line; }
    .daftar-pengumuman .isi-pengumuman details[open] .ringkasan,
    .daftar-pengumuman .isi-pengumuman details:not([open]) .tutup-pesan { display: none; }
    .daftar-pengumuman .isi-pengumuman {
        white-space: normal;
        overflow-wrap: anywhere;
    }
    .daftar-pengumuman .pagination {
        flex-wrap: wrap;
        margin-bottom: 0;
    }
    @media (max-width: 767.98px) {
        .daftar-pengumuman thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
        .daftar-pengumuman table, .daftar-pengumuman tbody { display: block; }
        .daftar-pengumuman tbody tr {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: center;
            gap: .75rem;
            padding: 1rem;
        }
        .daftar-pengumuman tbody tr + tr { border-top: 1px solid var(--tblr-border-color); }
        .daftar-pengumuman .card-table tbody tr > td {
            padding: 0;
            border: 0;
            white-space: normal;
        }
        .daftar-pengumuman td:nth-child(-n+2) { grid-column: 1 / -1; }
        .daftar-pengumuman .btn { min-height: 2.5rem; }
    }
</style>
@endpush

@section('content')
<div class="card daftar-pengumuman">
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead>
                <tr>
                    <th scope="col">Pengumuman</th>
                    <th scope="col">Jadwal tayang (WITA)</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($daftar as $item)
                @php
                    $status = $item->statusTayang();
                    $warna = match ($status) {
                        'Tayang' => 'green',
                        'Terjadwal' => 'blue',
                        'Ditarik' => 'red',
                        default => 'secondary',
                    };
                @endphp
                <tr>
                    <td class="isi-pengumuman">
                        <div class="fw-bold">{{ $item->judul }}</div>
                        @if (mb_strwidth($item->pesan) > 120)
                            <details>
                                <summary>
                                    <span class="ringkasan">{{ \Illuminate\Support\Str::limit($item->pesan, 120, '…') }}</span>
                                    <span class="tutup-pesan">Ringkas pesan</span>
                                </summary>
                                <div class="pesan-lengkap mt-1">{{ $item->pesan }}</div>
                            </details>
                        @else
                            <div class="pesan-lengkap">{{ $item->pesan }}</div>
                        @endif
                        <div class="text-secondary small mt-1">Dibuat oleh {{ $item->pembuat?->name ?? '—' }}</div>
                    </td>
                    <td class="text-nowrap">
                        <div>Mulai {{ $item->mulai_pada->translatedFormat('d M Y, H:i') }}<span class="d-md-none"> WITA</span></div>
                        <div class="text-secondary small">
                            @if ($item->selesai_pada)
                                Sampai {{ $item->selesai_pada->translatedFormat('d M Y, H:i') }}<span class="d-md-none"> WITA</span>
                            @else
                                Tanpa batas waktu
                            @endif
                        </div>
                    </td>
                    <td><span class="badge bg-{{ $warna }}-lt">{{ $status }}</span></td>
                    <td class="text-end text-nowrap">
                        @if ($item->dapatDiubah())
                            <a href="{{ route('panel.pengumuman.edit', $item) }}" class="btn btn-sm btn-outline-primary" aria-label="Ubah {{ $item->judul }}">
                                <i class="ti ti-edit me-1" aria-hidden="true"></i>Ubah
                            </a>
                            <form method="POST" action="{{ route('panel.pengumuman.tarik', $item) }}" class="d-inline"
                                  data-judul="{{ $item->judul }}" onsubmit="return confirm('Tarik pengumuman “' + this.dataset.judul + '”? Pengumuman ini tidak akan tampil di dasbor karyawan.')">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Tarik {{ $item->judul }}">
                                    <i class="ti ti-eye-off me-1" aria-hidden="true"></i>Tarik
                                </button>
                            </form>
                        @else
                            <span class="text-secondary d-none d-md-inline">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-secondary py-4">Belum ada pengumuman.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($daftar->hasPages())
        <div class="card-footer">{{ $daftar->links() }}</div>
    @endif
</div>
@endsection
