@push('head')
<link rel="stylesheet" href="{{ asset('assets/css/notifikasi-karyawan.css') }}?v={{ filemtime(public_path('assets/css/notifikasi-karyawan.css')) }}">
@endpush
<section id="ep-push" aria-label="Notifikasi E-Presensi"
    data-url="{{ route('pengingat', [], false) }}" data-worker="{{ asset('pengingat-sw.js') }}"
    data-key="{{ config('pengingat.publicKey') }}">
    <div class="ep-line">
        <span class="ep-symbol" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path id="ep-bell" d="M5 10a7 7 0 0 1 14 0q0 5 2 7H3q2-2 2-7M10 20q2 3 4 0M2 7l2-3M22 7l-2-3"/></svg>
        </span>
        <div role="status"><strong id="ep-title">Notifikasi saya</strong><small id="ep-state">Memeriksa perangkat…</small></div>
        <button type="button" id="ep-manage" aria-haspopup="dialog" hidden>Kelola ›</button>
    </div>
    <p id="ep-summary" hidden></p>
    <button type="button" class="ep-main" id="ep-open" aria-haspopup="dialog" hidden>Aktifkan notifikasi</button>
    <dialog aria-labelledby="ep-heading">
        <div class="ep-line">
            <strong id="ep-heading">Notifikasi di perangkat ini</strong>
            <button type="button" id="ep-close" aria-label="Tutup">×</button>
        </div>
        <div id="ep-list">
            <p id="ep-intro"></p>
            @foreach([
                ['Pengingat mengaji','Setiap hari pukul 16.00 WITA.', 'M12 6Q7 3 2 5v14q5-2 10 1 5-3 10-1V5q-5-2-10 1v14'],
                ['Absen pulang','10 menit sebelum dan 5 menit setelah jam pulang jika kamu belum absen pulang.', 'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M12 6v6l4 2'],
                ['Persetujuan Direksi','Saat pengajuanmu disetujui.', 'M6 3h12v18H6zM9 8h6M9 12h6M9 16h3']
            ] as [$namaPush, $infoPush, $ikonPush])
            <div class="ep-line ep-detail">
                <span class="ep-symbol" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="{{ $ikonPush }}"/></svg></span>
                <div><strong>{{ $namaPush }}</strong><small>{{ $infoPush }}</small></div>
            </div>
            @endforeach
            <div class="ep-note">Gunakan perangkat pribadi. Notifikasi tetap masuk setelah kamu keluar dari akun.</div>
        </div>
        <div id="ep-guide" hidden>
            <p id="ep-help"></p>
            <div class="ep-note">Di iPhone, tambahkan E-Presensi ke Layar Utama lewat menu Bagikan di Safari. Buka dari ikon tersebut dan periksa izin di Pengaturan → Notifikasi.</div>
        </div>
        <p role="alert" id="ep-error" hidden></p>
        <button type="button" class="ep-main" id="ep-action"></button>
    </dialog>
</section>
@push('scripts')
<script defer src="{{ asset('assets/js/notifikasi-karyawan.js') }}?v={{ filemtime(public_path('assets/js/notifikasi-karyawan.js')) }}"></script>
@endpush
