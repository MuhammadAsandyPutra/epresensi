{{-- Satu dialog untuk GPS, foto dan QR. showModal juga mengunci fokus di dalam dialog. --}}
<dialog id="proses-presensi" aria-labelledby="proses-judul" aria-describedby="proses-pesan">
    <div class="proses-kartu">
        <div id="proses-ikon" aria-hidden="true">
            <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="4">
                <path pathLength="1" d="M8 25 L19 36 L40 12"/>
            </svg>
        </div>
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
        position: relative; display: grid; place-items: center; width: 76px; height: 76px;
        margin: 8px auto 22px; border-radius: 50%; color: var(--hijau); background: #e3f5ec;
    }
    #proses-ikon:not(.sukses) svg { display: none; }
    #proses-ikon.sukses svg { width: 44px; }
    #proses-ikon:not(.sukses)::before {
        content: ""; width: 40px; height: 40px; border: 4px solid #b6ddca;
        border-top-color: var(--hijau); border-radius: 50%;
    }
    #proses-ikon::after {
        content: ""; position: absolute; inset: 0; border: 2px solid #209571;
        border-radius: 50%; opacity: 0;
    }
    @media (prefers-reduced-motion: no-preference) {
        html:not(.kurangi-gerak) #proses-presensi[open] .proses-kartu { animation: gerak-muncul .2s ease-out; }
        html:not(.kurangi-gerak) #proses-ikon:not(.sukses)::before { animation: putar-presensi .85s linear infinite; }
        html:not(.kurangi-gerak) #proses-ikon::after { animation: denyut-presensi 1.35s ease-out infinite; }
        html:not(.kurangi-gerak) #proses-ikon.sukses::after { animation-iteration-count: 1; }
        html:not(.kurangi-gerak) #proses-ikon.sukses path { animation: centang-presensi .42s ease-out; stroke-dasharray: 1; }
    }
    @keyframes putar-presensi { to { transform: rotate(360deg); } }
    @keyframes denyut-presensi { from { opacity: .52; } to { opacity: 0; transform: scale(1.5); } }
    @keyframes centang-presensi { from { stroke-dashoffset: 1; } to { stroke-dashoffset: 0; } }
    #proses-aksi { display: flex; gap: 10px; margin-top: 18px; }
    #proses-aksi button { flex: 1; min-height: 44px; }
    #proses-form, #wadah-pemindai { margin-top: 14px; }
    #proses-form small { color: #a52b20; }
</style>
<script src="{{ asset('assets/js/proses-presensi.js') }}?v={{ @filemtime(public_path('assets/js/proses-presensi.js')) }}"></script>
