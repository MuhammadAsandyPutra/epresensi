@extends('layouts.karyawan')

@section('judul', 'Profil')
@section('header', 'Profil Saya')

@section('content')
<div class="profil-saya">
<section class="kartu identitas">
    <div class="profil-ringkas">
        <img id="pratinjau-foto" src="{{ $karyawan->foto ? route('berkas.profil', $karyawan) : asset('assets/img/no_photo.png') }}" alt="Foto profil" class="rounded-circle" width="76" height="76">
        <div>
            <small>NIK {{ $karyawan->nik }}</small>
            <h1>{{ $karyawan->nama_lengkap }}</h1>
            <div>{{ $karyawan->jabatan }}</div>
        </div>
    </div>
    <dl>
        <div><dt>Departemen</dt><dd>{{ $karyawan->departemen?->nama_dept ?? '—' }}</dd></div>
        <div><dt>Cabang</dt><dd>{{ $karyawan->cabang?->nama_cabang ?? '—' }}</dd></div>
    </dl>
</section>

<section class="kartu" data-opsi-gerak hidden>
    <h2><ion-icon name="options-outline" aria-hidden="true"></ion-icon>Tampilan</h2>
    <label class="pilihan-gerak">
        <input type="checkbox" data-gerak aria-describedby="info-gerak">
        <span>Kurangi gerakan</span>
    </label>
    <small id="info-gerak">Terapkan di browser ini untuk semua menu karyawan.</small>
</section>

<form method="POST" action="{{ route('profil.update') }}" enctype="multipart/form-data" class="form-mobile">
    <section class="kartu">
    <h2><ion-icon name="person-outline"></ion-icon>Data pribadi</h2>
    @csrf
    @method('PUT')

    <div class="form-group">
        <label for="nama_lengkap">Nama lengkap</label>
        <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" value="{{ old('nama_lengkap', $karyawan->nama_lengkap) }}" required>
    </div>
    <div class="form-group">
        <label for="no_hp">No. HP</label>
        <input type="tel" id="no_hp" name="no_hp" class="form-control" value="{{ old('no_hp', $karyawan->no_hp) }}">
    </div>
    <div class="form-group">
        <label for="ulang_tahun">Ulang tahun (opsional)</label>
        <input id="ulang_tahun" class="form-control" name="ulang_tahun" maxlength="5" placeholder="DD-MM"
               value="{{ old('ulang_tahun', $karyawan->ulang_tahun) }}" aria-describedby="hint-ultah">
        <small id="hint-ultah">Isi tanggal dan bulan, misalnya 14-10, untuk ucapan di beranda Anda. Kosongkan untuk menonaktifkannya.</small>
        @error('ulang_tahun')<div class="text-danger" role="alert">{{ $message }}</div>@enderror
    </div>
    <div class="form-group">
        <label for="foto">Foto profil (JPG/PNG, maks 2 MB)</label>
        <input type="file" id="foto" name="foto" class="form-control" accept="image/png,image/jpeg" style="padding:6px">
    </div>

    </section>
    <section class="kartu" id="ganti-sandi">
    <h2><ion-icon name="lock-closed-outline"></ion-icon>Ganti kata sandi</h2>
    <p class="petunjuk">Kosongkan jika kata sandi tetap sama.</p>
    <div class="form-group">
        <label for="password_lama">Kata sandi lama</label>
        <input type="password" id="password_lama" name="password_lama" class="form-control" autocomplete="current-password">
    </div>
    <div class="form-group">
        <label for="password">Kata sandi baru (min. 8 karakter)</label>
        <input type="password" id="password" name="password" class="form-control" autocomplete="new-password">
    </div>
    <div class="form-group">
        <label for="password_confirmation">Ulangi kata sandi baru</label>
        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" autocomplete="new-password">
    </div>

    </section>
    <div class="px-3"><button type="submit" class="btn btn-primary btn-block btn-lg">Simpan Perubahan</button></div>
</form>

@php $sandiBawaan = $karyawan->sandiBelumDiganti(); @endphp
<div class="kartu" id="biometrik">
    <h2><ion-icon name="finger-print-outline"></ion-icon>Login biometrik</h2>
    <div style="font-size:13px;color:#52685d;margin:2px 0 10px">Masuk dengan Face ID, sidik jari, atau PIN perangkat. Data biometrik tetap di perangkat Anda dan tidak dikirim ke server.</div>

    @if ($sandiBawaan)
        <div class="alert alert-warning" role="alert" style="font-size:13px">Ganti kata sandi bawaan dulu (bagian di atas), lalu Anda bisa mengaktifkan biometrik.</div>
    @else
        @forelse ($karyawan->passkeys as $pk)
            <form method="POST" action="{{ route('passkey.hapus', $pk->id) }}" class="d-flex justify-content-between align-items-center form-hapus-biometrik" style="gap:10px;padding:8px 0;border-top:1px solid rgba(0,0,0,.07)">
                @csrf
                @method('DELETE')
                <div>
                    <div style="font-weight:600;font-size:14px">{{ $pk->nama }}</div>
                    <div style="font-size:12px;color:#52685d">Didaftarkan {{ $pk->created_at?->translatedFormat('d M Y') }}{{ $pk->terakhir_dipakai ? ' · terakhir dipakai '.$pk->terakhir_dipakai->diffForHumans() : '' }}</div>
                </div>
                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
            </form>
        @empty
            <div style="font-size:13px;color:#52685d;margin-bottom:8px">Belum ada perangkat yang terdaftar.</div>
        @endforelse

        <button type="button" id="tombol-aktifkan-biometrik" class="btn btn-primary btn-block mt-2">Daftarkan perangkat ini</button>
    @endif
</div>

<form method="POST" action="{{ route('logout') }}" class="px-3">
    @csrf
    <button type="submit" class="btn btn-outline-danger btn-block mb-3">Keluar dari akun</button>
</form>
</div>
@include('partials.pengingat-keamanan')
@endsection

@push('scripts')
<script src="{{ asset('assets/js/passkey.js') }}?v={{ @filemtime(public_path('assets/js/passkey.js')) }}"></script>
<script>
    (function () {
        const foto = document.getElementById('foto');
        const preview = document.getElementById('pratinjau-foto');
        const original = preview.src;
        let temporary;
        foto.addEventListener('change', () => {
            if (temporary) URL.revokeObjectURL(temporary);
            const file = foto.files[0];
            const invalid = file && (!['image/jpeg','image/png'].includes(file.type) || file.size > 2097152);
            foto.setCustomValidity(invalid ? 'Pilih gambar JPG atau PNG maksimal 2 MB.' : '');
            temporary = file && !invalid ? URL.createObjectURL(file) : null;
            preview.src = temporary || original;
            if (invalid) foto.reportValidity();
        });

        var tombol = document.getElementById('tombol-aktifkan-biometrik');

        async function aktifkanBiometrik() {
            if (!(await Passkey.tersedia())) {
                return Swal.fire({ icon: 'info', title: 'Perangkat belum mendukung', text: 'Buka lewat HTTPS di perangkat yang memiliki Face ID, sidik jari, atau PIN layar.' });
            }
            var isian = await Swal.fire({
                title: 'Aktifkan login biometrik',
                text: 'Untuk keamanan, masukkan kata sandi Anda saat ini.',
                input: 'password',
                inputAttributes: { autocomplete: 'current-password' },
                showCancelButton: true,
                confirmButtonText: 'Lanjut',
                cancelButtonText: 'Batal',
                inputValidator: function (v) { return v ? null : 'Kata sandi wajib diisi'; }
            });
            if (!isian.isConfirmed) { return; }

            Swal.fire({ title: 'Menunggu verifikasi', text: 'Ikuti petunjuk Face ID / sidik jari di perangkat Anda.', allowOutsideClick: false, didOpen: function () { Swal.showLoading(); } });
            try {
                var tujuan = await Passkey.daftar({
                    opsi: @json(route('passkey.daftar.opsi')),
                    simpan: @json(route('passkey.daftar')),
                    token: document.querySelector('meta[name=csrf-token]').content
                }, isian.value);
                if (tujuan) { window.location.hash = 'biometrik'; window.location.reload(); } else { Swal.close(); }
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'Biometrik belum aktif', text: e.message });
            }
        }

        if (tombol) { tombol.addEventListener('click', aktifkanBiometrik); }

        // Datang dari popup "Aktifkan sekarang" di Beranda
        if (tombol && new URLSearchParams(window.location.search).get('aktifkan') === '1') {
            history.replaceState(null, '', window.location.pathname + '#biometrik');
            aktifkanBiometrik();
        }

        document.querySelectorAll('.form-hapus-biometrik').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                Swal.fire({ icon: 'warning', title: 'Hapus perangkat ini?', text: 'Perangkat tersebut tidak bisa lagi dipakai masuk dengan biometrik.', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal' })
                    .then(function (r) { if (r.isConfirmed) { form.submit(); } });
            });
        });
    })();
</script>
@endpush
