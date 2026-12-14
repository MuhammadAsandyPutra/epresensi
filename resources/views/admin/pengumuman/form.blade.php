@extends('layouts.admin')

@php
    $edit = $pengumuman->exists;
    $isian = static function (string $nama, ?string $awal): string {
        $nilai = old($nama, $awal);
        return is_string($nilai) ? $nilai : '';
    };
@endphp
@section('judul', $edit ? 'Ubah Pengumuman' : 'Tambah Pengumuman')

@section('content')
<form method="POST" class="card" style="max-width:720px" action="{{ $edit ? route('panel.pengumuman.update', $pengumuman) : route('panel.pengumuman.store') }}">
    @csrf
    @if ($edit)
        @method('PUT')
    @endif
    <div class="card-body">
        <p class="text-secondary">Pengumuman akan tampil di dashboard seluruh karyawan.</p>
        <div class="mb-3">
            <label for="judul" class="form-label required">Judul</label>
            <input type="text" id="judul" name="judul" class="form-control @error('judul') is-invalid @enderror"
                value="{{ $isian('judul', $pengumuman->judul) }}" maxlength="120" required aria-describedby="info-judul">
            <div id="info-judul">
                @error('judul') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                <div class="form-hint mt-1 small">Maksimal 120 karakter.</div>
            </div>
        </div>
        <div class="mb-3">
            <label for="pesan" class="form-label required">Pesan</label>
            <textarea id="pesan" name="pesan" class="form-control @error('pesan') is-invalid @enderror"
                rows="6" maxlength="2000" required aria-describedby="info-pesan">{{ $isian('pesan', $pengumuman->pesan) }}</textarea>
            <div id="info-pesan">
                @error('pesan') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                <div class="form-hint mt-1 small">Maksimal 2.000 karakter.</div>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <label for="mulai_pada" class="form-label">Mulai tayang (WITA)</label>
                <input type="datetime-local" id="mulai_pada" name="mulai_pada" step="60"
                    class="form-control @error('mulai_pada') is-invalid @enderror" aria-describedby="info-mulai"
                    value="{{ $isian('mulai_pada', $pengumuman->mulai_pada?->format('Y-m-d\TH:i')) }}">
                <div id="info-mulai">
                    @error('mulai_pada') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    <div class="form-hint mt-1 small">Kosongkan agar pengumuman langsung tayang.</div>
                </div>
            </div>
            <div class="col-md-6">
                <label for="selesai_pada" class="form-label">Selesai tayang (WITA)</label>
                <input type="datetime-local" id="selesai_pada" name="selesai_pada" step="60"
                    class="form-control @error('selesai_pada') is-invalid @enderror" aria-describedby="info-selesai"
                    value="{{ $isian('selesai_pada', $pengumuman->selesai_pada?->format('Y-m-d\TH:i')) }}">
                <div id="info-selesai">
                    @error('selesai_pada') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    <div class="form-hint mt-1 small">Kosongkan agar pesan tayang hingga ditarik.</div>
                </div>
            </div>
        </div>
    </div>
    <div class="card-footer text-end">
        <a href="{{ route('panel.pengumuman.index') }}" class="btn btn-link">Batal</a>
        <button type="submit" class="btn btn-primary">{{ $edit ? 'Simpan perubahan' : 'Terbitkan' }}</button>
    </div>
</form>
@endsection
