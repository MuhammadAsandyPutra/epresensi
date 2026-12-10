@extends('layouts.auth', ['peran' => 'karyawan'])

@section('judul', 'Masuk Karyawan')

@section('form')
    <div class="section-heading">
        <h2>Selamat Datang</h2>
        <p>Masuk dengan NIK atau username dan kata sandi Anda.</p>
    </div>

    <form action="{{ route('login.proses') }}" method="POST" autocomplete="on">
        @csrf
        <div class="form-group">
            <label for="nik" class="form-label">NIK atau username</label>
            <div class="input-wrapper">
                <input type="text" id="nik" name="nik" class="form-control" value="{{ old('nik') }}" inputmode="text" autocomplete="username" maxlength="40" required autofocus>
            </div>
        </div>
        <div class="form-group">
            <label for="password" class="form-label">Kata Sandi</label>
            <div class="input-wrapper password-wrapper">
                <input type="password" id="password" name="password" class="form-control" autocomplete="current-password" required>
                <button type="button" id="toggle-password" class="password-toggle" aria-controls="password" hidden>Tampilkan</button>
            </div>
        </div>
        <label class="d-flex align-items-center mb-3" style="gap:8px;font-size:14px">
            <input type="checkbox" name="ingat" value="1"> Ingat saya di perangkat ini
        </label>
        <button type="submit" class="btn-login">Masuk</button>
    </form>

    {{-- Tombol biometrik: hanya tampil bila perangkat mendukung (diperiksa oleh passkey.js) --}}
    <div id="blok-biometrik" hidden>
        <div class="pemisah-atau"><span>atau</span></div>
        <button type="button" id="tombol-biometrik" class="btn-biometrik">
            <span aria-hidden="true">&#128274;</span> Masuk dengan Face ID / Sidik Jari
        </button>
        <div id="galat-biometrik" class="alert alert-danger" role="alert" hidden></div>
    </div>

    <p class="catatan-login">Lupa kata sandi? Hubungi HR untuk mereset akun Anda.</p>
@endsection

@push('head')
<style>
    .password-wrapper .form-control { padding-inline-end: 8rem; }
    .password-wrapper .password-toggle {
        inset-inline-end: 4px;
        inline-size: 7rem;
        min-height: 44px;
        color: var(--primary);
        font-weight: 600;
        border-radius: 8px;
    }
    .password-wrapper .password-toggle:focus-visible { outline: 2px solid var(--primary); }
    .pemisah-atau { display: flex; align-items: center; gap: 10px; margin: 18px 0 12px; color: var(--muted); font-size: 13px; }
    .pemisah-atau::before, .pemisah-atau::after { content: ""; flex: 1; height: 1px; background: currentColor; opacity: .25; }
    .btn-biometrik { width: 100%; padding: 13px; border-radius: 12px; font: inherit; font-weight: 600; cursor: pointer;
        background: transparent; color: var(--primary); border: 1.5px solid var(--primary); }
    .btn-biometrik:disabled { opacity: .6; cursor: wait; }
    #galat-biometrik { margin-top: 12px; }
</style>
@endpush

@push('scripts')
<script>
    (() => {
        const password = document.getElementById('password');
        const toggle = document.getElementById('toggle-password');

        toggle.addEventListener('click', () => {
            const showPassword = password.type === 'password';

            password.type = showPassword ? 'text' : 'password';
            toggle.textContent = showPassword ? 'Sembunyikan' : 'Tampilkan';
        });

        toggle.hidden = false;
    })();
</script>
<script src="{{ asset('assets/js/passkey.js') }}?v={{ @filemtime(public_path('assets/js/passkey.js')) }}"></script>
<script>
    (async function () {
        var blok = document.getElementById('blok-biometrik');
        if (!window.Passkey || !(await Passkey.tersedia())) { return; }
        blok.hidden = false;

        var tombol = document.getElementById('tombol-biometrik');
        var galat = document.getElementById('galat-biometrik');
        tombol.addEventListener('click', async function () {
            galat.hidden = true;
            tombol.disabled = true;
            try {
                var tujuan = await Passkey.masuk({
                    opsi: @json(route('passkey.login.opsi')),
                    verifikasi: @json(route('passkey.login')),
                    token: @json(csrf_token())
                });
                if (tujuan) { window.location.href = tujuan; return; }
            } catch (e) {
                galat.textContent = e.message;
                galat.hidden = false;
            }
            tombol.disabled = false;
        });
    })();
</script>
@endpush
