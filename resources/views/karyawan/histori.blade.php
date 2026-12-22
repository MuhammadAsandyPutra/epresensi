@extends('layouts.karyawan')
@section('judul', 'Riwayat')
@section('header', 'Riwayat Presensi')

@push('head')
<link rel="stylesheet" href="{{ asset('assets/css/histori.css') }}?v={{ @filemtime(public_path('assets/css/histori.css')) }}">
@endpush

@section('content')
<div class="histori-page" id="histori-page">
    <section class="histori-hero">
        <div class="histori-eyebrow">PRESENSI SAYA</div>
        <h1>Setiap hari berarti.</h1>
        <p>Pantau kehadiran dan ketepatan waktu Anda.</p>
        <span class="histori-period">{{ \App\Support\Waktu::namaBulan($bulan) }} {{ $tahun }}</span>
    </section>

    <nav class="histori-jump" aria-label="Bagian riwayat">
        <a href="#histori-periode">Riwayat presensi</a>
        <a href="#pencapaian">Pencapaian</a>
    </nav>
    @include('karyawan.partials.streak')
    @include('karyawan.partials.achievement')

    <form method="GET" action="{{ route('histori') }}" class="kartu form-mobile histori-period-form" id="histori-periode">
        <div>
            <label for="bulan">Bulan</label>
            <select id="bulan" name="bulan" class="form-control">
                @foreach (\App\Support\Waktu::NAMA_BULAN as $no => $nama)
                    <option value="{{ $no }}" @selected($no === $bulan)>{{ $nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="tahun">Tahun</label>
            <select id="tahun" name="tahun" class="form-control">
                @foreach (range(max(now()->year, $tahun), min(now()->year - 3, $tahun)) as $t)
                    <option value="{{ $t }}" @selected($t === $tahun)>{{ $t }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn btn-primary" type="submit">Tampilkan</button>
    </form>

    <section class="histori-stats" aria-label="Ringkasan bulanan">
        @foreach ([
            ['checkmark-circle-outline', 'Hadir', $ringkasan['hadir'], 'hari', 'success'],
            ['time-outline', 'Terlambat', $ringkasan['terlambat'], 'hari', 'orange'],
            ['calendar-outline', 'Izin/Sakit/Cuti', $ringkasan['izin'], 'hari', 'info'],
            ['alert-circle-outline', 'Tanpa keterangan', $ringkasan['alpa'], 'hari', 'danger'],
        ] as [$ikon, $label, $nilai, $satuan, $warna])
            <div class="histori-stat">
                <span class="histori-stat-icon chip-{{ $warna }}"><ion-icon name="{{ $ikon }}" aria-hidden="true"></ion-icon></span>
                <div class="histori-muted">{{ $label }}</div>
                <strong>{{ $nilai }} <small>{{ $satuan }}</small></strong>
            </div>
        @endforeach
        <div class="histori-punctual">
            <div class="histori-section-title"><span>Ketepatan waktu</span><strong>{{ $ringkasan['tepat'] === null ? '—' : $ringkasan['tepat'].'%' }}</strong></div>
            <progress max="100" value="{{ $ringkasan['tepat'] ?? 0 }}" aria-label="Persentase datang tepat waktu"></progress>
            <p class="histori-muted">Persentase dari kehadiran dengan jam masuk tercatat.</p>
        </div>
    </section>

    <section class="kartu histori-calendar" id="histori-calendar">
        <div class="histori-section-title">
            <h2>Kalender presensi</h2>
            <span class="histori-muted">{{ \App\Support\Waktu::namaBulan($bulan) }}</span>
        </div>
        <p class="histori-muted">Pilih tanggal untuk melihat detail.</p>
        <div class="histori-grid">
            @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $hari)
                <span class="histori-weekday">{{ $hari }}</span>
            @endforeach
            @for ($i = 1; $i < $awal->dayOfWeekIso; $i++)
                <span aria-hidden="true"></span>
            @endfor
            @foreach ($baris as $b)
                @php
                    $tanggal = $b['tanggal'];
                    $status = $b['status'];
                    $kode = $tanggal->isFuture() && ! $tanggal->isToday() && $status->value === 'belum' ? 'mendatang' : $status->value;
                    $label = $kode === 'mendatang' ? 'Mendatang' : $status->label();
                @endphp
                <a class="histori-day" href="#histori-{{ $tanggal->day }}" data-day="{{ $tanggal->day }}" data-status="{{ $kode }}" aria-label="{{ $tanggal->translatedFormat('l, d F Y') }} — {{ $label }}">
                    <span>{{ $tanggal->day }}</span><span class="histori-dot" aria-hidden="true"></span>
                </a>
            @endforeach
        </div>
        <div class="histori-legend">
            @foreach (['hadir'=>'Hadir','terlambat'=>'Terlambat','izin'=>'Izin/Sakit/Cuti','alpa'=>'Tanpa keterangan','libur'=>'Libur/Tanpa jadwal','belum'=>'Belum/Mendatang'] as $kode=>$label)
                <span data-status="{{ $kode }}"><i class="histori-dot" aria-hidden="true"></i>{{ $label }}</span>
            @endforeach
        </div>
    </section>

    <section class="histori-list-section" aria-label="Daftar riwayat">
        <div class="histori-section-title histori-list-heading">
            <h2>Riwayat harian</h2>
            <div class="histori-switch" hidden>
                <button type="button" data-view="calendar" aria-pressed="true">Kalender</button>
                <button type="button" data-view="list" aria-pressed="false">Daftar</button>
            </div>
        </div>
        <div class="histori-filter" hidden>
            <label for="histori-filter">Filter status</label>
            <select id="histori-filter" class="form-control">
                <option value="all">Semua status</option>
                @foreach (['hadir'=>'Hadir','terlambat'=>'Terlambat','izin'=>'Izin','sakit'=>'Sakit','cuti'=>'Cuti','alpa'=>'Tanpa keterangan','libur'=>'Libur','tanpa_jadwal'=>'Tidak ada jadwal','belum'=>'Belum','mendatang'=>'Mendatang'] as $kode=>$label)
                    <option value="{{ $kode }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <p id="histori-count" class="histori-muted" aria-live="polite"></p>
        @foreach ($baris->reverse() as $b)
            @php
                $tanggal = $b['tanggal'];
                $p = $b['presensi'];
                $status = $b['status'];
                $kode = $tanggal->isFuture() && ! $tanggal->isToday() && $status->value === 'belum' ? 'mendatang' : $status->value;
                $label = $kode === 'mendatang' ? 'Mendatang' : ($b['terlambat_menit'] > 0 ? 'Terlambat '.$b['terlambat_menit'].' mnt' : $status->label());
                $lengkap = $b['jam_in'] && $b['jam_out'];
                $durasi = $lengkap ? \App\Support\Waktu::detik($b['jam_out']) - \App\Support\Waktu::detik($b['jam_in']) : null;
            @endphp
            <details id="histori-{{ $tanggal->day }}" class="histori-record" data-record="{{ $tanggal->day }}" data-status="{{ $kode }}" data-future="{{ $tanggal->isFuture() && ! $tanggal->isToday() ? 1 : 0 }}">
                <summary>
                    <span class="histori-date"><strong>{{ $tanggal->day }}</strong><small>{{ $tanggal->translatedFormat('M') }}</small></span>
                    <span class="histori-record-main">
                        <strong>{{ $tanggal->translatedFormat('l') }}</strong>
                        <small>{{ $p ? \App\Support\Waktu::hm($b['jam_in']).' – '.\App\Support\Waktu::hm($b['jam_out']) : ($kode === 'mendatang' ? 'Belum berlangsung' : $status->label()) }}</small>
                    </span>
                    <span class="status-chip chip-{{ $status->warna() }}">{{ $label }}</span>
                    <ion-icon class="histori-chevron" name="chevron-down-outline" aria-hidden="true"></ion-icon>
                </summary>
                <div class="histori-detail">
                    @if ($p)
                        <div class="histori-times">
                            <div><span>Jam masuk</span><strong>{{ \App\Support\Waktu::hm($b['jam_in']) }}</strong></div>
                            <div><span>Jam pulang</span><strong>{{ \App\Support\Waktu::hm($b['jam_out']) }}</strong></div>
                        </div>
                        @if ($durasi !== null && $durasi >= 0)
                            <p class="histori-note">Rentang presensi: {{ intdiv($durasi, 3600) }} jam {{ intdiv($durasi % 3600, 60) }} menit (belum dikurangi istirahat).</p>
                        @endif
                        <div class="histori-tags">
                            <span class="status-chip chip-{{ $lengkap ? 'success' : 'secondary' }}">{{ $lengkap ? 'Presensi lengkap' : 'Presensi belum lengkap' }}</span>
                            <span class="status-chip chip-secondary">{{ $p->metode ? $p->labelMetode() : 'Metode tidak tercatat' }}</span>
                            @if ($p->luar_kantor) <span class="status-chip chip-info">Luar kantor</span> @endif
                            @if ($p->dikoreksi()) <span class="status-chip chip-info">Dikoreksi HR</span> @endif
                            @if ($b['tugas_luar']) <span class="status-chip chip-info">Tugas luar</span> @endif
                            @if ($b['pulang_cepat'] && ! $p->adaPulangCepat()) <span class="status-chip chip-orange">Pulang cepat</span> @endif
                            @if ($p->adaPulangCepat()) <span class="status-chip chip-warning">Pulang lebih awal · {{ $p->pulang_cepat_status->label() }}</span> @endif
                            @if ($p->adaLembur()) <span class="status-chip chip-info">Lembur {{ $p->lembur_menit }} mnt · {{ $p->lembur_status->label() }}</span> @endif
                        </div>
                        @if ($p->foto_in || $p->foto_out || $p->lokasi_in || $p->lokasi_out)
                            <div class="histori-evidence">
                                @foreach (['in'=>'Masuk', 'out'=>'Pulang'] as $jenis=>$nama)
                                    @php
                                        $foto = $p->{'foto_'.$jenis};
                                        $lokasi = $p->{'lokasi_'.$jenis};
                                    @endphp
                                    @if ($foto || $lokasi)
                                        <div>
                                            <strong>Bukti {{ strtolower($nama) }}</strong>
                                            @if ($foto)
                                                <a href="{{ route('berkas.presensi', [$p, $jenis]) }}" target="_blank" rel="noopener">
                                                    <img data-foto-presensi alt="Foto presensi {{ strtolower($nama) }}" decoding="async" hidden>
                                                    <noscript>Lihat foto presensi {{ strtolower($nama) }}</noscript>
                                                </a>
                                            @endif
                                            @if ($lokasi) <small>Lokasi: {{ $lokasi }}</small> @endif
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    @endif
                    @if ($b['keterangan'])
                        <p class="histori-note">{{ $b['keterangan'] }}</p>
                    @elseif (! $p)
                        <p class="histori-note">{{ $kode === 'mendatang' ? 'Tanggal ini belum berlangsung.' : $status->label() }}</p>
                    @endif
                </div>
            </details>
        @endforeach
        <p class="kosong" id="histori-empty" hidden>Tidak ada riwayat dengan filter ini.</p>
        <button type="button" class="tombol-hijau garis" id="histori-more" hidden>Lihat semua riwayat</button>
    </section>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/konten-terlihat.js') }}?v={{ @filemtime(public_path('assets/js/konten-terlihat.js')) }}" defer></script>
<script src="{{ asset('assets/js/histori.js') }}?v={{ @filemtime(public_path('assets/js/histori.js')) }}" defer></script>
@endpush
