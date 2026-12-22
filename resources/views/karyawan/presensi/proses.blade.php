{{-- Satu dialog untuk GPS, foto dan QR. showModal juga mengunci fokus di dalam dialog. --}}
<dialog id="proses-presensi" aria-labelledby="proses-judul" aria-describedby="proses-pesan">
    <div class="proses-kartu">
        <div id="proses-ikon" aria-hidden="true"></div>
        <div role="status" aria-live="polite" aria-atomic="true">
            <h2 id="proses-judul"></h2>
            <p id="proses-pesan"></p>
        </div>
        @if (request()->routeIs('presensi.qr'))
            <div id="wadah-pemindai" hidden></div>
        @endif
        <form id="proses-form" hidden>
            <textarea class="form-control" aria-labelledby="proses-judul" rows="3" maxlength="500" required></textarea>
            <small hidden role="alert">Isi minimal 5 karakter.</small>
        </form>
        <div id="proses-aksi" hidden>
            <button id="proses-batal" class="btn btn-outline-primary" type="button">Batal</button>
            <button id="proses-lanjut" class="btn btn-primary" type="submit" form="proses-form">Lanjutkan</button>
        </div>
    </div>
</dialog>
<style>
    html.presensi-sibuk, html.presensi-sibuk body { overflow: hidden; overscroll-behavior: none; }
    #proses-presensi:not([open]), #proses-presensi [hidden] { display: none !important; }
    #proses-presensi {
        position: fixed; inset: 0; margin: auto; padding: 0; border: 0; border-radius: 22px;
        width: min(360px, 90vw); height: fit-content; max-height: 88vh; overflow: auto;
        background: #fff; color: var(--teks); text-align: center; box-shadow: 0 16px 50px #062d2240;
    }
    #proses-presensi::backdrop { background: rgba(7, 34, 26, .63); }
    #proses-presensi.fallback { z-index: 2147483647; box-shadow: 0 0 0 150vmax rgba(7,34,26,.63); }
    .proses-kartu { padding: 25px 20px; }
    #proses-judul { font-size: 18px; line-height: 1.3; color: var(--hijau); margin: 0; font-weight: 700; }
    #proses-pesan { font-size: 14px; line-height: 1.5; color: #51645a; margin: 7px 0 0; overflow-wrap: anywhere; }
    #proses-ikon {
        width: 42px; height: 42px; margin: 0 auto 16px; border-radius: 50%; border: 4px solid #d9eee3;
        border-top-color: var(--hijau); animation: putar-presensi .85s linear infinite;
    }
    #proses-ikon.sukses { animation: none; background: #e3f5ec; border: 0; color: var(--hijau); font: bold 26px/42px sans-serif; }
    @keyframes putar-presensi { to { transform: rotate(360deg); } }
    @media (prefers-reduced-motion: reduce) { #proses-ikon { animation: none; } }
    #proses-aksi { display: flex; gap: 10px; margin-top: 18px; }
    #proses-aksi button { flex: 1; min-height: 44px; }
    #proses-form, #wadah-pemindai { margin-top: 14px; }
    #proses-form small { color: #a52b20; }
</style>
<script src="{{ asset('assets/js/proses-presensi.js') }}?v={{ @filemtime(public_path('assets/js/proses-presensi.js')) }}"></script>
