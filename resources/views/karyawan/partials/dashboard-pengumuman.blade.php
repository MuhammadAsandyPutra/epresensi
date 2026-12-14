@php
    $terbaru = $pengumumanAktif->first();
    $lainnya = $pengumumanAktif->skip(1);
    $pesan = str_replace(["\r\n", "\r"], "\n", $terbaru->pesan);
    $baris = array_slice(explode("\n", $pesan), 0, 3);
    $ringkas = \Illuminate\Support\Str::limit(implode("\n", $baris), 140, '');
    $panjang = $ringkas !== $pesan;
@endphp

<section class="dashboard-card dashboard-pengumuman" aria-labelledby="judul-pengumuman">
    <div role="alert">
        <div class="dashboard-heading">
            <div class="dashboard-section-title">
                <span class="dashboard-feature-icon"><ion-icon name="megaphone-outline" aria-hidden="true"></ion-icon></span>
                <h2 id="judul-pengumuman">Pengumuman</h2>
            </div>
            <time class="dashboard-muted" datetime="{{ $terbaru->mulai_pada->toIso8601String() }}">{{ $terbaru->mulai_pada->translatedFormat('d M Y, H:i') }} WITA</time>
        </div>
        <h3>{{ $terbaru->judul }}</h3>
        @unless ($panjang)
            <p>{{ $terbaru->pesan }}</p>
        @endunless
    </div>

    @if ($panjang)
        <details class="pengumuman-panjang">
            <summary>
                <span class="pengumuman-ringkas">{{ rtrim($ringkas, " .\n\t") }}…</span>
                <span class="dashboard-text-link">
                    <span class="pengumuman-buka">Baca selengkapnya</span>
                    <span class="pengumuman-tutup">Ringkas pesan</span>
                    <ion-icon name="chevron-down-outline" aria-hidden="true"></ion-icon>
                </span>
            </summary>
            <p>{{ $terbaru->pesan }}</p>
        </details>
    @endif

    @if ($lainnya->isNotEmpty())
        <details class="pengumuman-lain">
            <summary class="dashboard-text-link">
                {{ $lainnya->count() }} pengumuman lainnya
                <ion-icon name="chevron-down-outline" aria-hidden="true"></ion-icon>
            </summary>
            @foreach ($lainnya as $item)
                <details class="pengumuman-item">
                    <summary>
                        <span>
                            <strong>{{ $item->judul }}</strong>
                            <time class="dashboard-muted" datetime="{{ $item->mulai_pada->toIso8601String() }}">{{ $item->mulai_pada->translatedFormat('d M Y, H:i') }} WITA</time>
                        </span>
                        <ion-icon name="chevron-down-outline" aria-hidden="true"></ion-icon>
                    </summary>
                    <p>{{ $item->pesan }}</p>
                </details>
            @endforeach
        </details>
    @endif
</section>
