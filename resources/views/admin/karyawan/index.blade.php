@extends('layouts.admin')

@section('judul', 'Data Karyawan')
@section('aksi')
    <a href="{{ route('panel.karyawan.create') }}" class="btn btn-primary">
        <i class="ti ti-plus me-1" aria-hidden="true"></i>Tambah Karyawan
    </a>
@endsection

@section('content')
<form method="GET" class="card card-body mb-3 staff-filter d-print-none" role="search" aria-label="Cari karyawan">
    <div>
        <label class="form-label" for="staff-search">Cari nama / NIK</label>
        <input id="staff-search" type="search" name="cari" class="form-control" placeholder="Nama atau NIK" value="{{ $filter['cari'] ?? '' }}">
    </div>
    <div>
        <label class="form-label" for="staff-dept">Departemen</label>
        <select id="staff-dept" name="kode_dept" class="form-select">
            <option value="">Semua</option>
            @foreach ($departemenList as $d)
                <option value="{{ $d->kode_dept }}" @selected(($filter['kode_dept'] ?? '') === $d->kode_dept)>{{ $d->nama_dept }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label" for="staff-branch">Cabang</label>
        <select id="staff-branch" name="kode_cabang" class="form-select">
            <option value="">Semua</option>
            @foreach ($cabangList as $c)
                <option value="{{ $c->kode_cabang }}" @selected(($filter['kode_cabang'] ?? '') === $c->kode_cabang)>{{ $c->nama_cabang }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label" for="staff-status">Status</label>
        <select id="staff-status" name="status" class="form-select">
            <option value="">Semua</option>
            <option value="aktif" @selected(($filter['status'] ?? '') === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(($filter['status'] ?? '') === 'nonaktif')>Nonaktif</option>
        </select>
    </div>
    <button type="submit" class="btn btn-primary" aria-label="Cari karyawan" title="Cari karyawan">
        <i class="ti ti-search" aria-hidden="true"></i><span class="d-md-none ms-1">Cari</span>
    </button>
</form>

<div class="card staff-list">
    <div class="table-responsive">
        <table class="table card-table table-vcenter" aria-label="Daftar karyawan">
            <thead>
                <tr>
                    <th scope="col">Karyawan</th>
                    <th scope="col">Jabatan</th>
                    <th scope="col">Departemen</th>
                    <th scope="col">Cabang</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-end d-print-none">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($daftar as $k)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            @if ($k->foto)
                                <img src="{{ route('berkas.profil', $k) }}" class="staff-avatar" width="40" height="40" alt="" loading="lazy">
                            @else
                                @php
                                    $inisial = str($k->nama_lengkap)->squish()->explode(' ')->take(2)
                                        ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))->join('');
                                @endphp
                                <span class="staff-avatar" aria-hidden="true">{{ $inisial }}</span>
                            @endif
                            <div>
                                <div class="fw-bold">{{ $k->nama_lengkap }}</div>
                                <div class="text-secondary small">
                                    <span class="visually-hidden">NIK </span>{{ $k->nik }}@if (filled($k->no_hp)) · {{ $k->no_hp }}@endif
                                </div>
                            </div>
                        </div>
                    </td>
                    <td><span class="staff-label">Jabatan</span>{{ $k->jabatan ?: '—' }}</td>
                    <td><span class="staff-label">Departemen</span>{{ $k->departemen?->nama_dept ?? '—' }}</td>
                    <td><span class="staff-label">Cabang</span>{{ $k->cabang?->nama_cabang ?? '—' }}</td>
                    <td>
                        <span class="staff-label">Status</span>
                        <div class="d-flex flex-wrap gap-1">
                            <span class="badge bg-{{ $k->aktif ? 'green' : 'secondary' }}-lt">{{ $k->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                            @if ($k->boleh_presensi_luar)
                                <span class="badge bg-purple-lt" title="Boleh presensi dari luar kantor (ditahan sampai disetujui Direksi)">Luar kantor</span>
                            @endif
                        </div>
                    </td>
                    <td class="staff-tools d-print-none">
                        <div class="staff-actions">
                            <a href="{{ route('panel.karyawan.jadwal', $k) }}" class="btn btn-sm btn-outline-secondary"
                               title="Jadwal kerja" aria-label="Jadwal kerja {{ $k->nama_lengkap }}">
                                <i class="ti ti-calendar-time" aria-hidden="true"></i><span class="d-md-none">Jadwal</span>
                            </a>
                            <a href="{{ route('panel.kpi.show', $k) }}" class="btn btn-sm btn-outline-secondary"
                               title="KPI bulan ini" aria-label="KPI bulan ini {{ $k->nama_lengkap }}">
                                <i class="ti ti-chart-bar" aria-hidden="true"></i><span class="d-md-none">KPI</span>
                            </a>
                            <a href="{{ route('panel.karyawan.edit', $k) }}" class="btn btn-sm btn-outline-primary"
                               title="Ubah" aria-label="Ubah data {{ $k->nama_lengkap }}">
                                <i class="ti ti-edit" aria-hidden="true"></i><span class="d-md-none">Ubah</span>
                            </a>
                            <form method="POST" action="{{ route('panel.karyawan.reset-password', $k) }}"
                                  data-confirm="Reset kata sandi {{ $k->nama_lengkap }}? Sandi baru akan ditampilkan sekali." onsubmit="return confirm(this.dataset.confirm)">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-warning" title="Reset kata sandi" aria-label="Reset kata sandi {{ $k->nama_lengkap }}">
                                    <i class="ti ti-key" aria-hidden="true"></i><span class="d-md-none">Reset kata sandi</span>
                                </button>
                            </form>
                            @if ($k->aktif)
                                <form method="POST" action="{{ route('panel.karyawan.destroy', $k) }}"
                                      data-confirm="Nonaktifkan {{ $k->nama_lengkap }}? Riwayat presensi tetap tersimpan." onsubmit="return confirm(this.dataset.confirm)">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Nonaktifkan" aria-label="Nonaktifkan {{ $k->nama_lengkap }}">
                                        <i class="ti ti-user-off" aria-hidden="true"></i><span class="d-md-none">Nonaktifkan</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center py-4">
                        @if (array_filter($filter, 'filled'))
                            <p class="mb-2">Tidak ada karyawan yang sesuai dengan filter.</p>
                            <a href="{{ route('panel.karyawan.index') }}" class="btn btn-outline-primary">Hapus filter</a>
                        @elseif ($daftar->total())
                            <a href="{{ route('panel.karyawan.index') }}">Kembali ke halaman pertama</a>
                        @else
                            Belum ada data karyawan. Pilih “Tambah Karyawan” untuk memasukkan data pertama.
                        @endif
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($daftar->hasPages())
        <div class="card-footer d-print-none">{{ $daftar->links() }}</div>
    @endif
</div>
@endsection

@push('head')
<style>
    .card.staff-filter {
        display: grid;
        grid-template-columns: 1.25fr 1fr 1fr .8fr 52px;
        gap: 14px;
        align-items: end;
    }
    .staff-filter > div { min-width: 0; }
    .staff-filter input::placeholder { color: var(--panel-muted); }
    .staff-list td { overflow-wrap: anywhere; }
    .staff-avatar {
        display: grid;
        place-items: center;
        flex: none;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        font-weight: 700;
    }
    .staff-list tr:nth-child(4n + 1) span.staff-avatar { background: #def6ec; color: #07785a; }
    .staff-list tr:nth-child(4n + 2) span.staff-avatar { background: #e5efff; color: #2563c1; }
    .staff-list tr:nth-child(4n + 3) span.staff-avatar { background: #fff1d9; color: #a55808; }
    .staff-list tr:nth-child(4n) span.staff-avatar { background: #f0e9ff; color: #704bae; }
    .staff-label { display: none; }
    .staff-tools { width: 1%; }
    .staff-actions { display: flex; gap: 6px; justify-content: flex-end; }
    .staff-actions .btn { width: 36px; min-height: 36px; padding: 0; gap: 4px; }
    .staff-actions .btn-outline-warning { color: #894505; border-color: #ead6b2; }
    .staff-actions .btn-outline-warning:hover { background: #fff1d9; }
    .staff-actions .btn-outline-danger { color: #a52d34; border-color: #efcecf; }
    .staff-actions .btn-outline-danger:hover { background: #fce8e9; }
    @media screen and (min-width: 768px) and (max-width: 1199.98px) {
        .staff-list .card-table :is(th, td) { padding-inline: 8px; }
        .staff-list .card-table :is(th, td):first-child { padding-left: 16px; }
        .staff-list .card-table :is(th, td):last-child { padding-right: 16px; }
        .staff-actions { display: grid; grid-template-columns: repeat(3, auto); gap: 4px; }
    }
    @media screen and (max-width: 767.98px) {
        .card.staff-filter { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .staff-filter > div:first-child { grid-column: 1 / -1; }
        .panel .staff-list.card { background: transparent; border: 0; box-shadow: none; }
        .staff-list .table-responsive { overflow: visible; }
        .staff-list table, .staff-list tbody { display: block; }
        .staff-list thead { display: none; }
        .staff-list tbody { display: grid; gap: 14px; grid-template-columns: minmax(0, 1fr); }
        .staff-list tr {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            padding: 16px;
            background: white;
            border: 1px solid var(--panel-line);
            border-radius: 16px;
        }
        .panel .staff-list .card-table tbody td { display: block; padding: 0; border: 0; width: auto; white-space: normal; }
        .staff-list td:first-child, .staff-list .staff-tools { grid-column: 1 / -1; }
        .staff-label { display: block; color: var(--panel-muted); font-size: 12px; margin-bottom: 2px; }
        .staff-actions {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            padding-top: 12px;
            border-top: 1px solid var(--panel-line);
        }
        .staff-actions a { grid-column: span 2; }
        .staff-actions form { grid-column: span 3; }
        .staff-actions form:only-of-type { grid-column: 1 / -1; }
        .staff-actions .btn { width: 100%; min-height: 44px; height: 100%; font-size: 13px; white-space: normal; }
        .staff-list .card-footer { border: 0; justify-content: center; padding-inline: 0; }
    }
</style>
@endpush
