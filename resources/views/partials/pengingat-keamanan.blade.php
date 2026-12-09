{{--
    Popup SweetAlert pengingat keamanan untuk karyawan (dipakai di Beranda dan Profil):
    1) kata sandi masih bawaan dari HR  ->  diarahkan ke form ganti sandi
    2) belum mengaktifkan biometrik     ->  ditawari login Face ID / sidik jari (hanya bila perangkat mendukung)
    Sandi didahulukan. "Nanti saja" menyembunyikan popup sampai karyawan keluar dari akun.
--}}
@php
    $kar = auth('karyawan')->user();
    $paksaSandi = (bool) config('presensi.keamanan.paksa_ganti_sandi');
    $perluSandi = $kar->sandiBelumDiganti() && ($paksaSandi || ! session('keamanan.tunda.sandi'));
    $diProfil = request()->routeIs('profil.*');
    $perluBiometrik = ! $diProfil && ! $kar->sandiBelumDiganti() && ! session('keamanan.tunda.biometrik') && ! $kar->passkeys()->exists();
@endphp

@if ($perluSandi || $perluBiometrik)
@push('scripts')
@if ($perluBiometrik)
<script src="{{ asset('assets/js/passkey.js') }}?v={{ @filemtime(public_path('assets/js/passkey.js')) }}"></script>
@endif
<script>
    (async function () {
        var tunda = function (jenis) {
            return fetch(@json(route('keamanan.tunda')), {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                body: JSON.stringify({ jenis: jenis })
            }).catch(function () {});
        };

@if ($perluSandi)
        var hasil = await Swal.fire({
            icon: 'warning',
            title: 'Ganti kata sandi bawaan',
            html: 'Kata sandi Anda masih yang diberikan HR, sehingga <b>belum aman</b>.<br>Buat kata sandi baru yang hanya Anda yang tahu.',
            confirmButtonText: 'Ganti sekarang',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showCancelButton: {{ $paksaSandi ? 'false' : 'true' }},
            cancelButtonText: 'Nanti saja'
        });
        if (hasil.isConfirmed) {
@if ($diProfil)
            var kolom = document.getElementById('password_lama');
            document.getElementById('ganti-sandi').scrollIntoView({ behavior: 'smooth', block: 'start' });
            if (kolom) { kolom.focus({ preventScroll: true }); }
@else
            window.location.href = @json(route('profil.edit').'#ganti-sandi');
@endif
        } else {
            await tunda('sandi');
        }
        return;
@else
        if (!window.Passkey || !(await Passkey.tersedia())) { return; } // perangkat tanpa biometrik: tidak perlu diganggu
        var jawab = await Swal.fire({
            icon: 'question',
            title: 'Masuk lebih cepat dengan biometrik',
            html: 'Aktifkan <b>Face ID / sidik jari</b> agar lain kali masuk cukup sekali sentuh, tanpa mengetik NIK dan kata sandi.',
            confirmButtonText: 'Aktifkan sekarang',
            showCancelButton: true,
            cancelButtonText: 'Nanti saja'
        });
        if (jawab.isConfirmed) {
            window.location.href = @json(route('profil.edit').'?aktifkan=1#biometrik');
        } else {
            await tunda('biometrik');
        }
@endif
    })();
</script>
@endpush
@endif
