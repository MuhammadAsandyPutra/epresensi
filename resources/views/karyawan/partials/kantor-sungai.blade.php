{{-- Pertahankan nama partial agar pembaruan tidak menimpa penyesuaian pada beranda. --}}
<div class="kantor-visual koridor-kantor" data-waktu="{{ $waktuKantor->timestamp }}"
     data-dekorasi="{{ asset('assets/js/dekorasi-kantor.js') }}?v={{ @filemtime(public_path('assets/js/dekorasi-kantor.js')) }}"
     data-ultah="{{ $karyawan->ulang_tahun }}" data-milad="{{ \App\Models\Pengaturan::ambil('tema.milad') }}"
     data-ramadan="{{ \App\Models\Pengaturan::ambil('tema.ramadan') }}" data-idulfitri="{{ \App\Models\Pengaturan::ambil('tema.idulfitri') }}"
     data-libur="{{ (int) $kantor['libur'] }}" data-aktivitas="{{ $kantor['gerak'] }}"
     data-awal="{{ $kantor['awal'] }}" data-akhir="{{ $kantor['akhir'] }}" data-pulang="{{ $kantor['pulang'] }}">
    <div class="awan-kantor" aria-hidden="true"></div>
    <div class="kawanan" aria-hidden="true">
        <i></i><i></i><i></i>
    </div>
    <canvas width="880" height="548" aria-hidden="true"></canvas>
    <canvas class="orang-kantor" width="448" height="176" aria-hidden="true"></canvas>
    <canvas class="motor-kantor" width="192" height="120" aria-hidden="true"></canvas>
    <canvas class="mobil-kantor" width="296" height="128" aria-hidden="true"></canvas>
    <button type="button" class="putar-kantor" aria-label="Putar gedung kantor BPRS" hidden
            title="Ketuk, geser, atau gunakan tombol panah untuk memutar gedung"></button>
</div>

@push('scripts')
<script defer src="{{ asset('assets/js/aktivitas-kantor.js') }}?v={{ @filemtime(public_path('assets/js/aktivitas-kantor.js')) }}"></script>
@endpush
