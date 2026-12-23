@extends('layouts.admin')

@php $edit = $karyawan->exists; @endphp
@section('judul', $edit ? 'Ubah Karyawan' : 'Tambah Karyawan')

@section('content')
<form method="POST" enctype="multipart/form-data" class="card"
      action="{{ $edit ? route('panel.karyawan.update', $karyawan) : route('panel.karyawan.store') }}">
    @csrf
    @if ($edit) @method('PUT') @endif
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label required">NIK</label>
                @if ($edit)
                    <input type="text" class="form-control" value="{{ $karyawan->nik }}" disabled>
                @else
                    <input type="text" name="nik" class="form-control" value="{{ old('nik') }}" maxlength="20" required>
                @endif
            </div>
            <div class="col-md-8">
                <label for="username" class="form-label">Username</label>
                <input type="text" id="username" name="username" class="form-control" value="{{ old('username', $karyawan->username) }}" maxlength="40" autocomplete="off">
                <div class="form-hint">Opsional. Gunakan huruf, angka, titik, garis bawah, atau tanda hubung.</div>
            </div>
            <div class="col-md-8"><label class="form-label required">Nama lengkap</label><input type="text" name="nama_lengkap" class="form-control" value="{{ old('nama_lengkap', $karyawan->nama_lengkap) }}" maxlength="100" required></div>
            <div class="col-md-4"><label class="form-label">Jabatan</label><input type="text" name="jabatan" class="form-control" value="{{ old('jabatan', $karyawan->jabatan) }}" maxlength="60"></div>
            <div class="col-md-4">
                <label for="ulang_tahun" class="form-label">Tanggal lahir (hari dan bulan)</label>
                <input type="text" id="ulang_tahun" name="ulang_tahun" placeholder="DD-MM" maxlength="5"
                       class="form-control @error('ulang_tahun') is-invalid @enderror" autocomplete="off"
                       value="{{ old('ulang_tahun', $karyawan->ulang_tahun) }}" aria-describedby="info-ulang-tahun"
                       @error('ulang_tahun') aria-invalid="true" aria-errormessage="galat-ulang-tahun" @enderror>
                @error('ulang_tahun')<div id="galat-ulang-tahun" class="invalid-feedback" role="alert">{{ $message }}</div>@enderror
                <div id="info-ulang-tahun" class="form-hint">Contoh 14-10 untuk 14 Oktober. Kosongkan untuk menonaktifkan ucapan ulang tahun.</div>
            </div>
            <div class="col-md-4"><label class="form-label">No. HP</label><input type="text" name="no_hp" class="form-control" value="{{ old('no_hp', $karyawan->no_hp) }}" maxlength="20"></div>
            <div class="col-md-4"><label class="form-label">Jatah cuti / tahun (hari)</label><input type="number" name="jatah_cuti" class="form-control" min="0" max="60" value="{{ old('jatah_cuti', $karyawan->jatah_cuti ?? \App\Models\Pengaturan::ambil('cuti.jatah_tahunan')) }}"></div>
            <div class="col-md-6"><label class="form-label">Departemen</label>
                <select name="kode_dept" class="form-select"><option value="">— Pilih —</option>
                    @foreach ($departemenList as $d)<option value="{{ $d->kode_dept }}" @selected(old('kode_dept', $karyawan->kode_dept) === $d->kode_dept)>{{ $d->nama_dept }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label required">Cabang utama</label>
                <select name="kode_cabang" class="form-select" required><option value="">— Pilih —</option>
                    @foreach ($cabangList as $c)<option value="{{ $c->kode_cabang }}" @selected(old('kode_cabang', $karyawan->kode_cabang) === $c->kode_cabang)>{{ $c->nama_cabang }}</option>@endforeach</select></div>
            <fieldset class="col-12">
                <legend class="form-label">Cabang tambahan untuk presensi</legend>
                <div class="form-hint mb-2">Centang kantor yang juga boleh dipakai untuk presensi.</div>
                <input type="hidden" name="cabang_tambahan[]" value="">
                @php $kodeTambahan = old('cabang_tambahan', $edit ? $karyawan->cabangTambahan->modelKeys() : []); @endphp
                @foreach ($cabangList as $cabang)
                    <label class="form-check">
                        <input type="checkbox" class="form-check-input" name="cabang_tambahan[]" value="{{ $cabang->kode_cabang }}"
                               @checked(in_array($cabang->kode_cabang, (array) $kodeTambahan, true))>
                        <span class="form-check-label">{{ $cabang->nama_cabang }}</span>
                    </label>
                @endforeach
            </fieldset>
            <div class="col-md-6">
                <label class="form-label {{ $edit ? '' : 'required' }}">Kata sandi {{ $edit ? '(kosongkan bila tidak diubah)' : '' }}</label>
                <input type="password" name="password" class="form-control" minlength="8" autocomplete="new-password" {{ $edit ? '' : 'required' }}>
                <div class="form-text text-muted">Ini kata sandi <strong>sementara</strong>: karyawan diminta menggantinya saat pertama masuk{{ $edit ? ', dan biometrik lamanya dicabut bila kolom ini diisi' : '' }}.</div>
                <div class="form-hint">Minimal 8 karakter.</div>
            </div>
            <div class="col-md-6"><label class="form-label">Foto profil (opsional)</label><input type="file" name="foto" class="form-control" accept="image/png,image/jpeg"></div>
            <div class="col-12">
                <input type="hidden" name="aktif" value="0">
                <label class="form-check"><input type="checkbox" name="aktif" value="1" class="form-check-input" @checked(old('aktif', $karyawan->aktif))><span class="form-check-label">Karyawan aktif (dapat login &amp; presensi)</span></label>
            </div>
            <div class="col-12">
                <input type="hidden" name="boleh_presensi_luar" value="0">
                <label class="form-check"><input type="checkbox" name="boleh_presensi_luar" value="1" class="form-check-input" @checked(old('boleh_presensi_luar', $karyawan->boleh_presensi_luar))><span class="form-check-label">Boleh presensi dari luar kantor (mis. menagih angsuran)</span></label>
                <div class="form-hint">Presensi di luar radius kantor tidak ditolak, tetapi <strong>ditahan</strong> sampai Direksi menyetujui. Karyawan yang tidak ditandai tetap ditolak di luar radius. Saat presensi QR aktif, karyawan yang ditandai memakai tombol <strong>selfie</strong> (tombol QR disembunyikan).</div>
            </div>
        </div>
    </div>
    <div class="card-footer text-end"><a href="{{ route('panel.karyawan.index') }}" class="btn btn-link">Batal</a><button class="btn btn-primary">Simpan</button></div>
</form>
@endsection
