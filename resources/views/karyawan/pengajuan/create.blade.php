@extends('layouts.karyawan')
@section('judul', 'Pengajuan Baru')
@section('header', 'Pengajuan Baru')
@push('head')
<link rel="stylesheet" href="{{ asset('assets/css/pengajuan.css') }}?v={{ @filemtime(public_path('assets/css/pengajuan.css')) }}">
@endpush
@section('content')
<div class="leave-page">
    @include('karyawan.pengajuan.partials.saldo')
    <form method="POST" action="{{ route('izin.store') }}" enctype="multipart/form-data" class="leave-card form-mobile" id="leave-form" data-preview="{{ route('izin.pratinjau') }}" data-estimate="{{ route('izin.estimasi') }}">
        @csrf
        <div class="leave-heading"><h2 id="leave-step-title">Ajukan permohonan</h2><span id="leave-step" class="status-chip chip-secondary">Langkah 1/2</span></div>
        <div class="leave-steps" aria-hidden="true"><span></span><span id="leave-step-bar"></span></div>
        <div id="leave-fields">
            <fieldset class="leave-fieldset">
                <legend>Pilih jenis pengajuan</legend>
                <div class="leave-types">
                    @foreach ($jenis as $j)
                        <label class="leave-type">
                            <input type="radio" name="jenis" value="{{ $j->value }}" @checked((string) old('jenis', 3) === (string) $j->value) required>
                            <span class="leave-type-body">
                                <ion-icon name="{{ $j->ikon() }}" class="chip-{{ $j->warna() }}" aria-hidden="true"></ion-icon>
                                <strong>{{ $j->label() }}</strong><small>{{ [1=>'Keperluan pribadi',2=>'Kondisi kesehatan',3=>'Cuti tahunan',4=>'Keperluan pekerjaan',5=>'3 bulan kalender',6=>'Dengan surat dokter',7=>'Maks. '.config('presensi.izin.menikah_maks_hari').' hari kerja'][$j->value] }}</small>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <h3>Periode pengajuan</h3>
            <p id="info-menikah" class="leave-info" hidden>Untuk pernikahan Anda sendiri. Pilih maksimal {{ config('presensi.izin.menikah_maks_hari') }} hari kerja per pengajuan. Hari libur dan hari di luar jadwal tidak dihitung.</p>
            <p id="info-melahirkan" class="leave-info" hidden></p>
            <div class="leave-filter">
                <div><label for="tgl_izin">Tanggal mulai</label><input type="date" id="tgl_izin" name="tgl_izin" class="form-control" value="{{ old('tgl_izin', now()->toDateString()) }}" required></div>
                <div><label for="tgl_selesai">Tanggal selesai (opsional)</label><input type="date" id="tgl_selesai" name="tgl_selesai" class="form-control" value="{{ old('tgl_selesai') }}"></div>
            </div>
            <div class="leave-estimate" role="status" aria-live="polite"><ion-icon name="calendar-outline"></ion-icon><div><small>Estimasi hari kerja</small><strong id="leave-days">Pilih tanggal</strong><small id="leave-estimate-note">Mengikuti jadwal, hari libur dan rotasi Sabtu.</small></div></div>
            <div class="form-group" id="leave-location"><label for="lokasi_tugas">Tujuan/lokasi tugas</label><input type="text" id="lokasi_tugas" name="lokasi_tugas" maxlength="150" class="form-control" value="{{ old('lokasi_tugas') }}" placeholder="Contoh: Kantor Kas Banjarmasin"><small class="leave-muted">Tugas luar tetap memerlukan presensi selfie dan GPS.</small></div>
            <div class="form-group"><label for="keterangan">Keterangan <span id="leave-reason-label">(opsional)</span></label><textarea id="keterangan" name="keterangan" rows="3" maxlength="500" minlength="5" class="form-control" placeholder="Tulis alasan pengajuan">{{ old('keterangan') }}</textarea><small id="leave-reason-count" class="leave-muted"></small></div>
            <div class="form-group"><label for="lampiran">Lampiran pendukung</label><input class="form-control" type="file" id="lampiran" name="lampiran" accept=".jpg,.jpeg,.png,.pdf"><small class="leave-muted">JPG, PNG, PDF · maksimal {{ config('presensi.izin.lampiran_maks_kb') }} KB</small></div>
            <div id="leave-policy" class="leave-info" role="status"></div>
        </div>
        <div id="leave-review" hidden>
            <p class="leave-muted">Periksa informasi sebelum mengirim ke Direksi.</p>
            <dl class="leave-review-list">
                @foreach (['jenis_label'=>'Jenis pengajuan','mulai'=>'Tanggal mulai','selesai'=>'Tanggal selesai','hari'=>'Durasi','potong_cuti'=>'Dampak cuti','pinjam'=>'Pinjaman tahun depan','sisa_setelah'=>'Saldo setelah pengajuan','tahun'=>'Tahun saldo','lampiran'=>'Lampiran','lokasi_tugas'=>'Lokasi tugas','keterangan'=>'Keterangan'] as $key=>$label)
                    <div><dt>{{ $label }}</dt><dd data-review="{{ $key }}">—</dd></div>
                @endforeach
            </dl>
            <p class="leave-info">Pengajuan akan berstatus menunggu persetujuan Direksi. Saldo dan tanggal diperiksa ulang saat dikirim.</p>
            <button type="button" id="leave-edit" class="btn btn-outline-primary btn-block">Kembali dan edit</button>
        </div>
        <p id="leave-error" class="leave-error" role="alert" hidden></p>
        <button type="submit" id="leave-submit" class="btn btn-primary btn-block btn-lg">Kirim pengajuan</button>
        <noscript><p class="leave-muted">JavaScript nonaktif. Pengajuan tetap dapat dikirim dan akan divalidasi server secara langsung.</p></noscript>
    </form>
</div>
@endsection
@push('scripts')
<script src="{{ asset('assets/js/pengajuan.js') }}?v={{ @filemtime(public_path('assets/js/pengajuan.js')) }}" defer></script>
@endpush
