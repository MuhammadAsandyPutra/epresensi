@extends('layouts.auth', ['peran' => 'admin'])

@section('judul', 'Masuk Panel')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/login-admin.css') }}?v={{ @filemtime(public_path('assets/css/login-admin.css')) }}">
    <script src="{{ asset('assets/js/tema-admin.js') }}?v={{ filemtime(public_path('assets/js/tema-admin.js')) }}"></script>
    <link rel="stylesheet" href="{{ asset('assets/css/tema-admin.css') }}?v={{ filemtime(public_path('assets/css/tema-admin.css')) }}">
@endpush

@section('form')
    <div class="section-heading">
        @include('partials.tombol-tema-admin')
        <h2>Masuk ke panel</h2>
        <p>Untuk admin, HR, dan direksi.</p>
    </div>

    <form action="{{ route('panel.login.proses') }}" method="POST" autocomplete="on">
        @csrf
        <div class="form-group">
            <label for="email" class="form-label">Email</label>
            <div class="input-wrapper">
                <svg class="input-icon" aria-hidden="true" viewBox="0 0 24 24">
                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                    <path d="m3 7 9 6 9-6"/>
                </svg>
                <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}"
                    autocomplete="username" required autofocus @error('email') aria-invalid="true" @enderror>
            </div>
        </div>
        <div class="form-group">
            <label for="password" class="form-label">Kata sandi</label>
            <div class="input-wrapper password-wrapper">
                <svg class="input-icon" aria-hidden="true" viewBox="0 0 24 24">
                    <rect x="5" y="10" width="14" height="11" rx="2"/>
                    <path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v1"/>
                </svg>
                <input type="password" id="password" name="password" class="form-control"
                    autocomplete="current-password" required @error('password') aria-invalid="true" @enderror>
                <button type="button" id="toggle-password" class="password-toggle" aria-controls="password"
                    aria-label="Tampilkan kata sandi" hidden>
                    <svg aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M2 12Q6 5 12 5t10 7q-4 7-10 7T2 12Z"/>
                        <circle cx="12" cy="12" r="3"/>
                        <path class="eye-slash" d="m3 3 18 18"/>
                    </svg>
                </button>
            </div>
        </div>
        <button type="submit" class="btn-login">Masuk</button>
    </form>

    <p class="catatan-login">
        <a href="{{ route('login') }}">
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M20 12H4m7-7-7 7 7 7"/></svg>
            Portal karyawan
        </a>
    </p>
@endsection

@push('scripts')
<script>
    (() => {
        const password = document.getElementById('password');
        const toggle = document.getElementById('toggle-password');

        toggle.addEventListener('click', () => {
            const showPassword = password.type === 'password';
            password.type = showPassword ? 'text' : 'password';
            toggle.setAttribute('aria-label', showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });

        toggle.hidden = false;
    })();
</script>
@endpush
