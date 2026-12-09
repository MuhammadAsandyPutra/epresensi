@extends('layouts.admin')

@section('judul', 'Rotasi Sabtu')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/rotasi-sabtu.css') }}">
@endpush

@section('content')
<form class="rotasi" method="POST" action="{{ route('panel.rotasi-sabtu.update') }}" data-libur="{{ $libur->toJson() }}">
    @csrf
    @method('PUT')

    <header class="rotasi-intro">
        <div>
            <h2>Jadwal giliran Sabtu</h2>
            <p>Atur kelompok yang bertugas tiap pekan dan periksa jadwal sebelum menyimpan.</p>
        </div>
        <span class="rotasi-status">
            @if ($terbaru)
                Versi terakhir {{ $terbaru->mulai->translatedFormat('j M Y') }}
            @else
                Belum dikonfigurasi
            @endif
        </span>
    </header>

    <section class="card" aria-labelledby="pengaturan-rotasi">
        <div class="card-body">
            <h3 class="rotasi-heading" id="pengaturan-rotasi">Pengaturan rotasi</h3>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="rotasi-mulai">Sabtu mulai berlaku</label>
                    <input class="form-control @error('mulai') is-invalid @enderror" type="date" name="mulai" id="rotasi-mulai"
                        value="{{ old('mulai', $mulai) }}" min="{{ $minimum }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="rotasi-awal">Kelompok pertama</label>
                    <select class="form-select" name="kelompok_awal" id="rotasi-awal" required>
                        @foreach (['A', 'B'] as $kelompok)
                            <option value="{{ $kelompok }}" @selected(old('kelompok_awal', $kelompokAwal) === $kelompok)>Kelompok {{ $kelompok }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="rotasi-shift">Jam kerja Sabtu</label>
                    <select class="form-select" name="kode_jam_kerja" id="rotasi-shift" required>
                        <option value="">Pilih jam kerja</option>
                        @foreach ($jamKerja as $jam)
                            @php
                                $rentang = \App\Support\Waktu::hm($jam->jam_masuk).'–'.\App\Support\Waktu::hm($jam->jam_pulang).' WITA';
                            @endphp
                            <option value="{{ $jam->kode_jam_kerja }}" data-rentang="{{ $rentang }}"
                                @selected(old('kode_jam_kerja', $terbaru?->kode_jam_kerja) === $jam->kode_jam_kerja)>
                                {{ $jam->nama_jam_kerja }} · {{ $rentang }}
                            </option>
                        @endforeach
                    </select>
                    @if ($jamKerja->isEmpty())
                        <p class="form-hint">Minta Admin menambahkan jam kerja di menu Jam Kerja.</p>
                    @endif
                </div>
            </div>
            <p class="text-secondary mb-0 mt-3">Kelompok A dan B bergantian setiap pekan. Hari libur diambil dari menu Hari Libur dan tetap dihitung dalam urutan rotasi.</p>
        </div>
    </section>

    <div class="rotasi-grid">
        <section class="card" aria-labelledby="kalender-rotasi">
            <div class="card-body">
                <div class="rotasi-section-head">
                    <div>
                        <h3 class="rotasi-heading mb-1" id="kalender-rotasi">Pratinjau kalender</h3>
                        <p class="text-secondary mb-0" id="rotasi-bulan" aria-live="polite"></p>
                    </div>
                    <div class="btn-list flex-nowrap" id="rotasi-navigasi" hidden>
                        <button type="button" class="btn btn-icon" id="rotasi-prev" aria-label="Bulan sebelumnya"><i class="ti ti-chevron-left" aria-hidden="true"></i></button>
                        <button type="button" class="btn btn-icon" id="rotasi-next" aria-label="Bulan berikutnya"><i class="ti ti-chevron-right" aria-hidden="true"></i></button>
                    </div>
                </div>
                <noscript><p class="text-secondary mt-3">Aktifkan JavaScript untuk melihat pratinjau kalender.</p></noscript>
                <div class="rotasi-kalender" id="rotasi-kalender"></div>
                <div id="rotasi-detail" class="rotasi-detail" aria-live="polite" hidden></div>
            </div>
        </section>

        <section class="card" aria-labelledby="kelompok-rotasi">
            <div class="card-body">
                <h3 class="rotasi-heading mb-1" id="kelompok-rotasi">Kelompok karyawan</h3>
                <p class="text-secondary">Karyawan di luar rotasi mengikuti jadwal reguler.</p>
                <div class="rotasi-section-head mb-3" id="rotasi-filter" hidden>
                    <label class="visually-hidden" for="rotasi-cari">Cari nama, NIK, atau cabang</label>
                    <input type="search" class="form-control" id="rotasi-cari" placeholder="Cari nama, NIK, atau cabang">
                    <div class="rotasi-counts" id="rotasi-jumlah" aria-live="polite"></div>
                </div>
                @php
                    $anggotaLama = collect(old('anggota', []))->pluck('kelompok', 'nik')->all();
                @endphp
                <div class="rotasi-anggota" id="rotasi-anggota">
                    @forelse ($karyawan as $orang)
                        @php
                            $nilai = array_key_exists($orang->nik, $anggotaLama) ? $anggotaLama[$orang->nik] : ($anggota[$orang->nik] ?? null);
                        @endphp
                        <div class="rotasi-orang" data-nama="{{ $orang->nama_lengkap }}">
                            <div class="rotasi-identitas">
                                <strong>{{ $orang->nama_lengkap }}</strong>
                                <span class="text-secondary">{{ $orang->nik }} · {{ $orang->cabang?->nama_cabang ?? 'Tanpa cabang' }}</span>
                            </div>
                            <input type="hidden" name="anggota[{{ $loop->index }}][nik]" value="{{ $orang->nik }}">
                            <label class="visually-hidden" for="kelompok-{{ $loop->index }}">Kelompok {{ $orang->nama_lengkap }} ({{ $orang->nik }})</label>
                            <select class="form-select" id="kelompok-{{ $loop->index }}" name="anggota[{{ $loop->index }}][kelompok]">
                                <option value="" @selected(!$nilai)>Di luar rotasi</option>
                                <option value="A" @selected($nilai === 'A')>Kelompok A</option>
                                <option value="B" @selected($nilai === 'B')>Kelompok B</option>
                            </select>
                        </div>
                    @empty
                        <p class="text-secondary mb-0">Belum ada karyawan aktif.</p>
                    @endforelse
                </div>
                <p class="text-secondary mt-3 mb-0" id="rotasi-kosong" hidden>Tidak ada karyawan yang cocok dengan pencarian.</p>
            </div>
        </section>
    </div>

    <footer class="card">
        <div class="card-body rotasi-section-head">
            <p class="text-secondary mb-0">Jadwal yang disimpan digunakan untuk presensi, pengajuan, dan rekap mulai tanggal berlaku.</p>
            <input type="hidden" name="form_lengkap" value="1">
            <button class="btn btn-primary" type="submit" @disabled($jamKerja->isEmpty())>Simpan rotasi</button>
        </div>
    </footer>
</form>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/rotasi-sabtu.js') }}" defer></script>
@endpush
