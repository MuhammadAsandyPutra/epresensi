@extends('layouts.karyawan')
@section('judul','Uang Harian')
@section('header','Uang Harian')
@push('head')
<link rel="stylesheet" href="{{ asset('assets/css/dompet.css') }}?v={{ filemtime(public_path('assets/css/dompet.css')) }}">
@endpush
@section('content')
@php $skema = $saldo['skema']; @endphp
<main id="dompet">
    <div class="uh-head">
        <h1>Saldo saya</h1>
        <form method="get" action="{{ route('dompet') }}">
            <select aria-label="Periode tunjangan" name="bulan" id="uh-month">
                @if ($awal->lt(now()->startOfMonth()->subMonths(23)))
                    <option selected value="{{ $awal->format('Y-m') }}">{{ $awal->translatedFormat('F Y') }}</option>
                @endif
                @for ($i=0; $i<24; $i++)
                    @php $opsi=now()->startOfMonth()->subMonths($i); @endphp
                    <option value="{{ $opsi->format('Y-m') }}" @selected($opsi->isSameMonth($awal))>{{ $opsi->translatedFormat('F Y') }}</option>
                @endfor
            </select>
            <noscript><button>Tampilkan</button></noscript>
        </form>
    </div>
    <div class="uh-grid">
        <div>
            <section class="uh-hero">
<div class="dw-art" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 220 190" aria-hidden="true">
<defs>
<linearGradient id="front" x1="0" y1="0" x2=".46" y2="1"><stop stop-color="#beeccd"/><stop offset=".08" stop-color="#70d5af"/><stop offset=".56" stop-color="#22a984"/><stop offset="1" stop-color="#007569"/></linearGradient>
<linearGradient id="trim" x2="0" y2="1"><stop stop-color="#a3f9dc"/><stop offset=".7" stop-color="#327f62"/><stop offset="1" stop-color="#07463f"/></linearGradient>
<linearGradient id="coin" x1=".2" y1="0" x2=".75" y2=".9"><stop stop-color="#fff5b4"/><stop offset=".45" stop-color="#ffda6f"/><stop offset="1" stop-color="#e69627"/></linearGradient>
<linearGradient id="edge"><stop stop-color="#cf6f16"/><stop offset=".35" stop-color="#ffcc4e"/><stop offset=".75" stop-color="#be610a"/><stop offset="1" stop-color="#ffa832"/></linearGradient>
<g id="rp"><circle cx="3" cy="2" r="20" fill="url(#edge)"/><circle r="20" fill="url(#coin)" stroke="#ffe191"/><circle r="15.8" fill="none" stroke="#e5932d" stroke-width="1.6"/><circle cy=".6" r="15" fill="none" stroke="#ffe898"/>
<text text-anchor="middle" x="0" y="5" font-size="15" font-weight="700" fill="#b76411">Rp</text></g>
<g id="star" fill="#ffe9a2"><path d="M0-8Q1-1 7 0Q1 1 0 8Q-1 1 -7 0Q-1-1 0-8"/></g>
<g id="bill"><rect width="55" height="92" rx="4" fill="#c5edb3" stroke="#edffd5" stroke-width="1.3"/><path d="M6 14Q14 14 14 6H41Q41 14 49 14V78Q41 78 41 86H14Q14 78 6 78Z" fill="#57b88d"/><circle cx="27" cy="40" r="15" fill="#aedc99"/><circle cx="27" cy="15" r="3" fill="#d0f8c3"/></g>
<g id="disk"><rect x="-23" width="46" height="7" fill="url(#edge)"/><ellipse cy="7" rx="23" ry="6" fill="url(#edge)"/><ellipse rx="23" ry="6" fill="url(#coin)" stroke="#ffe491"/><ellipse rx="18" ry="4" fill="#e39a25"/></g>
</defs>
<ellipse cx="116" cy="171" rx="84" ry="8" fill="#00372f" opacity=".45"/>
<g id="bag" transform="rotate(-8 115 100)">
<path d="M46 78Q46 64 61 61L164 50Q184 49 184 66V143Q184 154 170 155L60 160Q46 160 46 144Z" fill="#063d38" stroke="url(#trim)" stroke-width="4"/>
<use href="#bill" transform="translate(43 40) rotate(-14)"/><use href="#bill" transform="translate(96 19) rotate(5)"/><use href="#bill" transform="translate(131 24) rotate(23)"/>
<path d="M60 65Q54 70 66 73L172 76Q184 76 184 89V150Q184 166 170 167L60 164Q44 163 44 145V80Q44 66 60 65" fill="#005144"/>
<path d="M46 68Q45 78 60 78L168 82Q178 82 178 93V150Q178 161 167 161L57 157Q42 156 42 142V80Q42 72 46 68" fill="url(#front)" stroke="url(#trim)" stroke-width="2.6"/>
<path d="M49 84L164 89Q171 89 171 97V146Q171 154 162 154L60 150Q49 149 49 140Z" stroke="#c6f3cf" stroke-dasharray="3.4 3" fill="none" opacity=".7"/>
<path d="M181 108H149a17 17 0 0 0 0 34H179Q189 142 189 132V116Q189 108 181 108" opacity=".42" fill="#003f3a"/>
<path d="M183 104H149a17 17 0 0 0 0 34H183Q190 138 190 130V112Q190 104 183 104" stroke="#60caa0" stroke-width="1.5" fill="#075548"/>
<circle cx="151" cy="122" r="9.5" fill="url(#edge)"/><circle cx="150" cy="120" r="8" fill="url(#coin)" stroke="#ffefb8"/>
<path d="M63 100L78 101M63 106L86 107" stroke="#eefbe2" stroke-width="3" stroke-linecap="round" opacity=".65"/>
</g>
<g transform="translate(49 144)"><use href="#disk" y="14"/><use href="#disk" y="7"/><use href="#disk"/></g>
<use href="#rp" transform="translate(77 152) rotate(12) scale(.93)"/>
<g class="coin"><use href="#rp" transform="translate(180 35) rotate(19) scale(.83)"/></g>
<use href="#star" x="28" y="50"/><use href="#star" x="197" y="76"/><use href="#star" x="24" y="120"/><use href="#star" x="66" y="17"/>
</svg>
</div>
                <div class="uh-caption">Akumulasi periode ini
                    <button type="button" id="uh-mask" aria-label="Sembunyikan nominal" aria-pressed="false">
                        <svg width="20" height="20" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" aria-hidden="true"><path d="M2 12Q12-4 22 12Q12 28 2 12Z"/><circle cx="12" cy="12" r="3"/><path id="uh-slash" d="M3 3L21 21"/></svg>
                    </button>
                </div>
                <strong class="uh-amount">{{ $rp($saldo['total']) }}</strong>
                <span>{{ $saldo['jumlah'] }} hari hadir</span>
                <div class="uh-foot"><span>Periode</span><b>1–{{ $akhir->translatedFormat('d F Y') }}</b></div>
            </section>
            <section class="uh-card">
                <h2>Rincian tunjangan</h2>
                <div class="uh-bar" aria-hidden="true">
                    @foreach (['makan','transport','tetap'] as $key)<i class="{{ $key }}" style="width:{{ $saldo[$key]*100/max(1,$saldo['total']) }}%"></i>@endforeach
                </div>
                @foreach ($skema->harian() ? ['makan'=>'Uang makan','transport'=>'Transport'] : ['makan'=>'Uang makan'] as $key=>$label)
                    <div class="uh-line">
                        <span class="uh-symbol {{ $key }}">
                            <svg viewBox="0 0 24 24" width="19" height="19" stroke="currentColor" stroke-linecap="round" fill="none" stroke-width="1.8" aria-hidden="true">
                                <path d="{{ $key==='makan'?'M3 4v5a3 3 0 0 0 6 0V4M6 4v17M18 3q-5 3-5 11h5M18 3v18':'M4 10l2-5h12l2 5m-16 0h16l2 3v5H2v-5l2-3m1 4h2m10 0h2M4 18v2m16-2v2M3 10H2m19 0h1' }}"/>
                            </svg>
                        </span>
                        <div><b>{{ $label }}</b><small>{{ $key==='makan' ? $saldo['penuh'] : $saldo['hari_transport'] }} hari × <span class="uh-amount">{{ $key==='makan' ? 'Rp30.000' : 'Rp20.000' }}</span></small></div>
                        <strong class="uh-amount">{{ $rp($saldo[$key]) }}</strong>
                    </div>
                @endforeach
                @if ($saldo['tetap'])
                    <div class="uh-line">
                        <span class="uh-symbol tetap">
                            <svg viewBox="0 0 24 24" width="19" height="19" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" fill="none" stroke-width="1.8" aria-hidden="true"><path d="M4 6h16v14H4zM4 10h16M8 3v4m8-4v4M9 15h6"/></svg>
                        </span>
                        <div><b>{{ $skema->harian() ? 'Tambahan bulanan' : 'Tetap bulanan' }}</b><small>{{ $skema->harian() ? 'Nominal tetap, di luar hari hadir' : 'Pengganti uang transport harian' }}</small></div>
                        <strong class="uh-amount">{{ $rp($saldo['tetap']) }}</strong>
                    </div>
                @elseif ($skema->jenis === \App\Enums\JenisSkema::MobilKantor)
                    <p class="uh-info">Anda memakai fasilitas mobil kantor, sehingga menerima uang makan tanpa uang transport.</p>
                @endif
                <details class="uh-rules">
                    <summary>{{ $saldo['telat'] }} hari terlambat di kantor · Aturan</summary>
                    Presensi masuk pada hari kerja langsung menambah saldo.
                    @if ($skema->harian())
                    Hadir tepat waktu dan tugas luar mendapat uang makan serta transport. Jika terlambat di kantor melewati toleransi, hanya transport yang dihitung.
                    @else
                    Hadir tepat waktu dan tugas luar mendapat uang makan. Jika terlambat di kantor melewati toleransi, uang makan hari itu tidak dihitung.
                    @endif
                    Tanpa presensi masuk, izin, sakit, cuti, alpa, dan libur bernilai Rp0.
                </details>
            </section>
            <aside>@include('partials.dompet-beta')</aside>
        </div>
        <section class="uh-card uh-history">
            <div class="uh-head"><h2>Riwayat harian</h2><span id="uh-count" aria-live="polite">{{ count($saldo['harian']) }} hari</span></div>
            <div class="uh-filters" role="group" aria-label="Filter riwayat">
                @foreach (['semua'=>'Semua','penuh'=>$skema->harian() ? 'Penuh' : 'Uang makan','telat'=>'Terlambat','nol'=>'Rp0'] as $key=>$label)
                    <button data-filter="{{ $key }}" aria-pressed="{{ $key==='semua'?'true':'false' }}">{{ $label }}</button>
                @endforeach
            </div>
            @foreach ($saldo['harian'] as $r)
                <details data-jenis="{{ $r['jenis'] }}" @if (! $r['total']) data-nol @endif>
                    <summary>
                        <span class="uh-date">{{ $r['tanggal']->format('d') }}<small>{{ $r['tanggal']->translatedFormat('M') }}</small></span>
                        <span><b>{{ $r['tanggal']->translatedFormat('l') }}</b><small>{{ $r['status'] }}</small></span>
                        <b class="uh-amount">{{ $rp($r['total']) }}</b>
                    </summary>
                    <div class="uh-detail">
                        <div>Jam masuk <b>{{ $r['masuk'] }} WITA</b></div>
                        <div>Uang makan <b class="uh-amount">{{ $rp($r['makan']) }}</b></div>
                        @if ($skema->harian())
                        <div>Transport <b class="uh-amount">{{ $rp($r['transport']) }}</b></div>
                        @endif
                        @if ($r['jenis']==='telat')<small>Terlambat melewati toleransi jam masuk. {{ $skema->harian() ? 'Hanya transport yang dihitung.' : 'Uang makan tidak dihitung.' }}</small>@endif
                    </div>
                </details>
            @endforeach
            <p id="uh-empty" hidden>Tidak ada hari yang sesuai dengan filter ini.</p>
        </section>
    </div>
</main>
@endsection
@push('scripts')
<script defer src="{{ asset('assets/js/dompet.js') }}?v={{ filemtime(public_path('assets/js/dompet.js')) }}"></script>
@endpush
