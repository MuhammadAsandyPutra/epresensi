@if (request()->routeIs('login', 'dashboard', 'panel.login', 'panel.dashboard')
    && !$errors->any() && !session()->hasAny(['galat', 'sukses'])
    && !str_contains((string) session('url.intended'), '/presensi/'))
{{-- Template pasif. Form dan tombol presensi tetap bekerja tanpa JavaScript. --}}
<template id="ep-splash-template">
    <div id="ep-splash" aria-hidden="true">
        <style>
            #ep-splash {
                position: fixed; inset: 0; z-index: 2147483646; isolation: isolate; overflow: hidden;
                background: radial-gradient(ellipse at 50% 41%, #17664f 0%, #0a493d 43%, #042f2a 92%);
                color: #fffdf5; font: 500 16px/1.25 system-ui, -apple-system, sans-serif;
                text-align: center; touch-action: none; user-select: none; cursor: pointer;
                animation: ep-finish 1.55s ease-in both;
            }
            #ep-splash svg { display: block; max-width: none; }
            #ep-splash .ep-weave {
                position: absolute; top: 0; width: 100%; height: 40%;
                mask-image: linear-gradient(black, transparent);
                -webkit-mask-image: linear-gradient(black, transparent);
            }
            #ep-splash .ep-identity {
                position: absolute; top: 42%; left: 0; width: 100%; transform: translateY(-50%);
            }
            #ep-splash .ep-symbol { width: min(225px, 55vw, 30vh); height: auto; margin: 0 auto; }
            #ep-splash .ep-title {
                font-size: clamp(31px, min(10vw, 5.7vh), 52px); font-weight: 730;
                letter-spacing: -.046em; margin: 4px 0 9px; animation: ep-rise .52s .18s both;
            }
            #ep-splash .ep-bank {
                display: flex; align-items: center; justify-content: center; gap: 12px;
                font-size: clamp(12px, 3.6vw, 16px); color: #f8e4af; letter-spacing: .035em;
                animation: ep-rise .52s .29s both;
            }
            #ep-splash .ep-bank::before, #ep-splash .ep-bank::after {
                content: ""; width: min(8vw, 46px); height: 1px; background: linear-gradient(90deg,transparent,#d7b875);
            }
            #ep-splash .ep-bank::after { transform: rotate(180deg); }
            #ep-splash .ep-city {
                position: absolute; bottom: 0; left: 50%; width: max(100%, 470px);
                height: min(28vh, 280px); transform: translateX(-50%); pointer-events: none;
            }
            #ep-splash .ep-pin { transform-origin: 110px 157px; animation: ep-land .62s cubic-bezier(.2,.8,.3,1) both; }
            #ep-splash .ep-check { stroke-dasharray: 1; animation: ep-mark .35s .41s ease-out both; }
            #ep-splash .ep-ripple { transform-origin: 110px 157px; animation: ep-echo .9s .38s ease-out both; }
            #ep-splash .ep-stars { animation: ep-rise .42s .4s both; }
            #ep-splash .ep-facade { animation: ep-rise .7s .1s both; }
            @keyframes ep-finish {
                0%, 81% { opacity: 1; }
                100% { opacity: 0; visibility: hidden; }
            }
            @keyframes ep-rise { from { opacity: 0; transform: translateY(10px); } }
            @keyframes ep-land {
                0% { opacity: 0; transform: translateY(-24px) scale(.8); }
                62% { opacity: 1; transform: scale(1.03,.94); }
                83% { transform: scale(.98,1.025); }
                100% { transform: scale(1); }
            }
            @keyframes ep-mark { from { stroke-dashoffset: 1; } to { stroke-dashoffset: 0; } }
            @keyframes ep-echo { from { opacity: 1; transform: scale(.42); } to { opacity: 0; transform: scale(1.55); } }
            @media (max-height: 500px) {
                #ep-splash .ep-identity { top: 48%; }
                #ep-splash .ep-city { height: 16vh; }
                #ep-splash .ep-title { font-size: 27px; }
            }
            @media (prefers-reduced-motion: reduce) { #ep-splash { display: none; } }
        </style>

        <svg class="ep-weave" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <pattern id="ep-tile" width="84" height="84" patternUnits="userSpaceOnUse">
                    <path d="M42 0 54 12H72V30L84 42 72 54V72H54L42 84 30 72H12V54L0 42 12 30V12H30Z
                             M0 0 12 12 42 0 72 12 84 0M0 84 12 72 0 42 12 12M84 84 72 72 84 42 72 12M12 72 42 84 72 72"
                          stroke="#abdbb3" stroke-opacity=".12" stroke-width=".9" fill="none"/>
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#ep-tile)"/>
        </svg>

        <div class="ep-identity">
            <svg class="ep-symbol" viewBox="0 0 220 188" fill="none" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <linearGradient id="ep-gold" x1="0" y1="0" x2=".8" y2="1">
                        <stop stop-color="#fff5cf"/><stop offset=".46" stop-color="#f8d58c"/><stop offset="1" stop-color="#c79243"/>
                    </linearGradient>
                    <path id="ep-star" d="M0-8Q1-1 7 0Q1 1 0 8Q-1 1-7 0Q-1-1 0-8" fill="#ffe9b1"/>
                </defs>
                <circle cx="110" cy="85" r="76" stroke="#d2eccf" opacity=".12"/>
                <circle cx="110" cy="85" r="64" stroke="#ffebaf" opacity=".38" stroke-dasharray="1 6.45" stroke-linecap="round"/>
                <g class="ep-stars">
                    <use href="#ep-star" x="176" y="46"/><use href="#ep-star" x="44" y="122"/>
                    <use href="#ep-star" transform="translate(56 33) scale(.58)"/>
                    <use href="#ep-star" transform="translate(185 110) scale(.6)"/>
                </g>
                <g stroke="#e9c57c">
                    <ellipse cx="110" cy="157" rx="46" ry="9" fill="#0a4033" stroke-opacity=".46"/>
                    <ellipse cx="110" cy="157" rx="30" ry="5" stroke-opacity=".8"/>
                    <ellipse class="ep-ripple" cx="110" cy="157" rx="51" ry="12"/>
                </g>
                <g class="ep-pin">
                    <path d="M110 156C103 144 59 107 59 79a51 51 0 1 1 102 0c0 28-44 65-51 77Z" fill="url(#ep-gold)"/>
                    <circle cx="110" cy="79" r="32" fill="#0a473a" stroke="#ffe7aa" stroke-width="2"/>
                    <path class="ep-check" d="m95 79 10 10 21-22" pathLength="1" stroke="#fff4d8" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/>
                </g>
            </svg>
            <div class="ep-title">E-Presensi</div>
            <div class="ep-bank">BPRS Barkah Gemadana</div>
        </div>

        {{-- Koridor kantor dalam garis arsitektur, tanpa foto atau pustaka tambahan. --}}
        <svg class="ep-city" viewBox="0 0 500 216" preserveAspectRatio="xMidYMax meet" fill="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="ep-horizon">
                    <stop stop-color="white" stop-opacity="0"/><stop offset=".18" stop-color="white"/>
                    <stop offset=".82" stop-color="white"/><stop offset="1" stop-color="white" stop-opacity="0"/>
                </linearGradient>
                <mask id="ep-edge"><rect width="500" height="216" fill="url(#ep-horizon)"/></mask>
                <pattern id="ep-glass" width="11" height="15" patternUnits="userSpaceOnUse">
                    <path d="M0 15V0H11" stroke="#a2cdb0" opacity=".45"/>
                </pattern>
                <g id="ep-tree" stroke-linecap="round">
                    <path d="M0 0v-56m0 32 12-14M0-32l-10-11"/>
                    <path d="M-1-17c-19-1-24-13-17-25-2-12 8-28 17-28 11 0 19 14 18 27 8 12 2 25-18 26Z"/>
                </g>
                <g id="ep-block">
                    <path d="M-12 181V76h50v105M42 181V105h33v76M75 181V51h48v130M80 51v-9h36v9m-30-9V31M130 181V87h26v94M162 181v-67h36v67" fill="#0b483d"/>
                    <path d="M0 82h31v87H0zm48 29h22v59H48zm33-51h35v116H81zm54 33h15v80h-15z" fill="url(#ep-glass)" stroke="none"/>
                </g>
            </defs>
            <g stroke="#7ab69f" stroke-width=".9" opacity=".36" mask="url(#ep-edge)">
                <use href="#ep-block"/><use href="#ep-block" transform="translate(500 15) scale(-1 .92)"/>
                <path d="M0 181H500M0 188H500M80 215l118-27m222 27-118-27m-88 27 24-27m48 27-24-27"/>
            </g>
            <g class="ep-facade" stroke="#9ccaab" stroke-width="1.15" stroke-linejoin="round">
                <g fill="#0a4036">
                    <path d="M181 181V27h112v154ZM293 52h34v129h-34ZM305 63h12v36h-12ZM178 27V11h118v16Z"/>
                    <path d="M181 28h19v107h-19M185 135V33h11v102m-11-92h11"/>
                    <path d="M208 40h70v32h-70zm0 45h70v32h-70z" fill="url(#ep-glass)"/>
                    <path d="M181 141h112v40H181Z" fill="url(#ep-glass)"/>
                    <path d="M175 134h124v7H175Zm40 47v-36h42v36m-36 0v-30h30v30m-15 0v-30"/>
                    <path d="M163 181h176M217 185h38"/>
                </g>
                <path d="M182 23l5-8 5 8Z" fill="#ecc879" stroke="none"/>
                <text x="242" y="22" fill="#f1d393" stroke="none" text-anchor="middle" font-size="8" font-weight="700" font-family="system-ui,sans-serif" letter-spacing=".5">BARKAH GEMADANA</text>
                <path d="M221 46h9v13h-9zm33 0h9v13h-9zm11 45h9v13h-9zm-55 0h9v13h-9zm12 61h13v28h-13zm15 0h13v28h-13z" fill="#f1cf87" opacity=".76" stroke="none"/>
                <g stroke="#77ad90">
                    <use href="#ep-tree" x="145" y="181"/><use href="#ep-tree" x="355" y="181"/>
                    <use href="#ep-tree" transform="translate(109 181) scale(.7)"/><use href="#ep-tree" transform="translate(395 181) scale(.8)"/>
                </g>
            </g>
        </svg>
    </div>
</template>
<script>
(() => {
    const template = document.getElementById('ep-splash-template');
    const key = 'epresensi.splash';
    try {
        if (sessionStorage.getItem(key) || matchMedia('(prefers-reduced-motion: reduce)').matches ||
            localStorage.getItem('epresensi.kurangiGerak') === '1') return;
        sessionStorage.setItem(key, '1');
    } catch {
        // Jika penyimpanan diblokir, jangan mengulang pembuka di setiap halaman.
        return;
    }

    const splash = template.content.firstElementChild;
    template.replaceWith(splash);
    const timeout = setTimeout(closeSplash, 1900);
    function closeSplash() {
        clearTimeout(timeout);
        splash.remove();
        window.removeEventListener('keydown', closeSplash);
        window.removeEventListener('pagehide', closeSplash);
    }
    splash.addEventListener('animationend', event => {
        if (event.animationName === 'ep-finish') closeSplash();
    });
    splash.addEventListener('click', closeSplash);
    window.addEventListener('keydown', closeSplash);
    window.addEventListener('pagehide', closeSplash);
})();
</script>
@endif
