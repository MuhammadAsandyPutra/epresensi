@extends('layouts.karyawan')

@section('judul', 'Profil')
@section('header', 'Profil Saya')

@section('content')
<div class="kartu text-center" style="margin-top:12px">
    <img src="{{ $karyawan->foto ? route('berkas.profil', $karyawan) : asset('assets/img/no_photo.png') }}" alt="Foto" class="rounded-circle" width="88" height="88" style="object-fit:cover">
    <div style="font-size:18px;font-weight:700;margin-top:8px">{{ $karyawan->nama_lengkap }}</div>
    <div style="font-size:13px;color:var(--redam)">NIK {{ $karyawan->nik }} · {{ $karyawan->jabatan }}</div>
    <div style="font-size:13px;color:var(--redam)">{{ $karyawan->departemen?->nama_dept }} · {{ $karyawan->cabang?->nama_cabang }}</div>
</div>

<form method="POST" action="{{ route('profil.update') }}" enctype="multipart/form-data" class="kartu form-mobile">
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
        <label for="foto">Foto profil (JPG/PNG, maks 2 MB)</label>
        <input type="file" id="foto" name="foto" class="form-control" accept="image/png,image/jpeg" style="padding:6px">
    </div>

    <hr id="ganti-sandi">
    <div style="font-weight:600;margin-bottom:6px">Ganti kata sandi <span class="text-muted" style="font-weight:400">(kosongkan bila tidak diganti)</span></div>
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

    <button type="submit" class="btn btn-primary btn-block btn-lg">Simpan Perubahan</button>
</form>

@php $sandiBawaan = $karyawan->sandiBelumDiganti(); @endphp
<div class="kartu" id="biometrik">
    <div style="font-weight:700">Login biometrik</div>
    <div style="font-size:13px;color:var(--redam);margin:2px 0 10px">Masuk dengan Face ID, sidik jari, atau PIN perangkat. Data biometrik tetap di perangkat Anda dan tidak dikirim ke server.</div>

    @if ($sandiBawaan)
        <div class="alert alert-warning" role="alert" style="font-size:13px">Ganti kata sandi bawaan dulu (bagian di atas), lalu Anda bisa mengaktifkan biometrik.</div>
    @else
        @forelse ($karyawan->passkeys as $pk)
            <form method="POST" action="{{ route('passkey.hapus', $pk->id) }}" class="d-flex justify-content-between align-items-center form-hapus-biometrik" style="gap:10px;padding:8px 0;border-top:1px solid rgba(0,0,0,.07)">
                @csrf
                @method('DELETE')
                <div>
                    <div style="font-weight:600;font-size:14px">{{ $pk->nama }}</div>
                    <div style="font-size:12px;color:var(--redam)">Didaftarkan {{ $pk->created_at?->translatedFormat('d M Y') }}{{ $pk->terakhir_dipakai ? ' · terakhir dipakai '.$pk->terakhir_dipakai->diffForHumans() : '' }}</div>
                </div>
                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
            </form>
        @empty
            <div style="font-size:13px;color:var(--redam);margin-bottom:8px">Belum ada perangkat yang terdaftar.</div>
        @endforelse

        <button type="button" id="tombol-aktifkan-biometrik" class="btn btn-primary btn-block mt-2">Daftarkan perangkat ini</button>
    @endif
</div>

<form method="POST" action="{{ route('logout') }}" class="px-3">
    @csrf
    <button type="submit" class="btn btn-outline-danger btn-block mb-3">Keluar dari akun</button>
</form>
@include('partials.pengingat-keamanan')
@endsection

@push('scripts')
<script src="{{ asset('assets/js/passkey.js') }}?v={{ @filemtime(public_path('assets/js/passkey.js')) }}"></script>
<script>
    (function () {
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
