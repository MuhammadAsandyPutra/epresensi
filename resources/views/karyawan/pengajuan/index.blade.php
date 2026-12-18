@extends('layouts.karyawan')
@section('judul', 'Pusat Pengajuan')
@section('header', 'Pusat Pengajuan')
@push('head')
<link rel="stylesheet" href="{{ asset('assets/css/pengajuan.css') }}?v={{ @filemtime(public_path('assets/css/pengajuan.css')) }}">
@endpush
@section('content')
<div class="leave-page">
    @include('karyawan.pengajuan.partials.saldo')
    @if ($notifikasi > 0)
        <a class="leave-notice" href="{{ route('izin.index', ['notifikasi' => 1]) }}">
            <ion-icon name="notifications-outline" aria-hidden="true"></ion-icon>
            <span><strong>{{ $notifikasi }} keputusan belum dibaca</strong><small>Lihat hasil persetujuan Direksi</small></span>
            <ion-icon name="chevron-forward-outline" aria-hidden="true"></ion-icon>
        </a>
    @endif
    <div class="leave-heading"><h2>Ringkasan pengajuan</h2><a class="leave-action" href="{{ route('izin.create') }}">+ Ajukan baru</a></div>
    <div class="leave-stats">
        @foreach ([0=>'Menunggu',1=>'Disetujui',2=>'Ditolak'] as $key=>$label)
            <a class="leave-stat {{ isset($filter['status']) && (int)$filter['status'] === $key ? 'selected' : '' }}" href="{{ route('izin.index', array_merge(array_intersect_key($filter, ['jenis'=>true]), ['status'=>$key])) }}">
                <span class="status-chip chip-{{ ['warning','success','danger'][$key] }}">{{ $label }}</span>
                <strong>{{ $statistik[$key] ?? 0 }}</strong>
            </a>
        @endforeach
    </div>
    <div class="leave-card">
        <div class="leave-heading"><h2>Riwayat aktivitas</h2><small>{{ $daftar->total() }} pengajuan</small></div>
        <form method="GET" action="{{ route('izin.index') }}" class="leave-filter">
            <div><label for="filter-status">Status</label><select class="form-control" id="filter-status" name="status"><option value="">Semua status</option>
                @foreach (\App\Enums\StatusPengajuan::cases() as $s)
                    <option value="{{ $s->value }}" @selected(isset($filter['status']) && (int)$filter['status'] === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select></div>
            <div><label for="filter-jenis">Jenis</label><select class="form-control" id="filter-jenis" name="jenis"><option value="">Semua jenis</option>
                @foreach (\App\Enums\JenisPengajuan::cases() as $j)
                    <option value="{{ $j->value }}" @selected(isset($filter['jenis']) && (int)$filter['jenis'] === $j->value)>{{ $j->label() }}</option>
                @endforeach
            </select></div>
            <button class="btn btn-primary" type="submit">Terapkan</button>
            <a class="leave-action" href="{{ route('izin.index') }}">Reset</a>
        </form>
        @if (isset($filter['notifikasi']))
            <p class="leave-muted">Menampilkan keputusan belum dibaca.</p>
        @endif
    </div>
    @forelse ($daftar as $p)
        @php
            $s = $p->status_approved;
            $unread = in_array($s, [\App\Enums\StatusPengajuan::Disetujui, \App\Enums\StatusPengajuan::Ditolak], true) && $p->diputuskan_pada && ! $p->notifikasi_dibaca_pada;
        @endphp
        <details class="leave-record" @if($unread && isset($filter['notifikasi'])) open @endif>
            <summary>
                <span class="leave-icon chip-{{ $p->jenis()->warna() }}"><ion-icon name="{{ [1=>'document-text-outline',2=>'heart-outline',3=>'calendar-outline',4=>'briefcase-outline',5=>'heart-circle-outline',6=>'add-circle-outline'][$p->jenis()->value] }}" aria-hidden="true"></ion-icon></span>
                <span class="leave-record-copy"><strong>{{ $p->jenis()->label() }}</strong><small>{{ $p->tgl_izin->translatedFormat('d M Y') }} @if ($p->tgl_selesai && ! $p->tgl_selesai->isSameDay($p->tgl_izin)) – {{ $p->tgl_selesai->translatedFormat('d M Y') }} @endif</small><small>@if ($p->jenis()->maternitas()){{ (int) $p->tgl_izin->diffInDays($p->tanggalAkhir()) + 1 }} hari kalender · @endif{{ $p->jumlah_hari }} hari kerja</small></span>
                <span class="leave-record-status"><span class="status-chip chip-{{ $s->warna() }}">{{ $s->label() }}</span>@if ($unread) <span class="leave-new">Baru</span> @endif</span>
                <ion-icon name="chevron-down-outline" class="leave-chevron" aria-hidden="true"></ion-icon>
            </summary>
            <div class="leave-detail">
                <div class="leave-heading"><strong>Detail pengajuan</strong><small>#{{ $p->id }}</small></div>
                @if ($p->keterangan)<p>{{ $p->keterangan }}</p>@endif
                @if ($p->lokasi_tugas)<p><ion-icon name="location-outline"></ion-icon> {{ $p->lokasi_tugas }}</p>@endif
                @if ($p->potong_cuti)
                    <p class="leave-info">{{ $p->jumlah_hari }} hari {{ $p->status_approved === \App\Enums\StatusPengajuan::Menunggu || $p->status_approved === \App\Enums\StatusPengajuan::Disetujui ? 'diperhitungkan dalam' : 'tidak lagi membebani' }} jatah cuti.</p>
                @elseif ($p->jenis()->maternitas())
                    <p class="leave-info">Tidak mengurangi saldo cuti tahunan.</p>
                @elseif ($p->jenis()->bisaBerdokumen() && $p->lampiran)
                    <p class="leave-info">Berdokumen: tidak memotong cuti.</p>
                @endif
                @if ($p->hari_pinjam > 0)<p class="leave-info">Rincian pengajuan: {{ $p->hari_pinjam }} hari pinjaman dari jatah {{ $p->tgl_izin->year + 1 }}.</p>@endif
                <ol class="leave-timeline">
                    <li><strong>Pengajuan diterima</strong><small>{{ $p->created_at?->translatedFormat('d M Y, H:i') ?? 'Tanggal tidak tercatat' }}</small></li>
                    <li class="{{ $s === \App\Enums\StatusPengajuan::Menunggu ? 'pending' : '' }}"><strong>{{ $s === \App\Enums\StatusPengajuan::Menunggu ? 'Menunggu persetujuan Direksi' : $s->label() }}</strong><small>{{ $p->diputuskan_pada?->translatedFormat('d M Y, H:i') ?? ($s === \App\Enums\StatusPengajuan::Dibatalkan ? 'Dibatalkan oleh karyawan' : 'Belum ada waktu keputusan') }}</small></li>
                    @if ($p->sudahDiketahuiHr())<li><strong>Diketahui HR/Admin</strong><small>{{ $p->diketahui_hr_pada->translatedFormat('d M Y, H:i') }}</small></li>@endif
                </ol>
                @if ($p->catatan_hr)<p class="leave-info"><strong>Catatan Direksi:</strong> {{ $p->catatan_hr }}</p>@endif
                @if ($p->lampiran)<a class="leave-action" href="{{ route('berkas.lampiran', $p) }}" target="_blank" rel="noopener">Lihat lampiran <ion-icon name="open-outline"></ion-icon></a>@endif
                @if ($unread)
                    <form method="POST" action="{{ route('izin.baca', $p) }}">@csrf
                        <input type="hidden" name="keputusan" value="{{ $p->getRawOriginal('diputuskan_pada') }}">
                        <button class="btn btn-outline-primary btn-block" type="submit">Tandai sudah dibaca</button>
                    </form>
                @endif
                @if ($s === \App\Enums\StatusPengajuan::Menunggu)
                    <form method="POST" action="{{ route('izin.batal', $p) }}" onsubmit="return confirm('Batalkan pengajuan ini?')">@csrf
                        <button class="btn btn-outline-danger btn-block" type="submit">Batalkan pengajuan</button>
                    </form>
                @endif
            </div>
        </details>
    @empty
        <div class="leave-card leave-empty"><ion-icon name="file-tray-outline"></ion-icon><strong>Tidak ada pengajuan</strong><p>Ubah filter atau buat pengajuan baru.</p><a href="{{ route('izin.create') }}" class="leave-action">Ajukan baru</a></div>
    @endforelse
    {{ $daftar->links() }}
</div>
@endsection
