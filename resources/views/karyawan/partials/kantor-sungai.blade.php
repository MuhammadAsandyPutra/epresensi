{{-- Pertahankan nama partial agar pembaruan tidak menimpa penyesuaian pada beranda. --}}
<div class="kantor-visual koridor-kantor" data-waktu="{{ $waktuKantor->timestamp }}">
    <div class="awan-kantor" aria-hidden="true"></div>
    <canvas width="880" height="548" aria-hidden="true"></canvas>
    <canvas class="mobil-kantor" width="296" height="128" aria-hidden="true"></canvas>
    <button type="button" class="putar-kantor" aria-label="Putar gedung kantor BPRS" hidden
            title="Ketuk, geser, atau gunakan tombol panah untuk memutar gedung"></button>
</div>
