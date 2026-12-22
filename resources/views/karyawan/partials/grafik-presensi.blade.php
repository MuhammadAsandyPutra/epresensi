@php
    // "Hadir" sudah mencakup keterlambatan. Setiap hari hanya masuk satu segmen.
    $segmen = [
        ['Tepat waktu', $ringkasan['hadir'] - $ringkasan['terlambat'], '#0b8060'],
        ['Terlambat', $ringkasan['terlambat'], '#eaa22c'],
        ['Izin/sakit/cuti', $ringkasan['izin'] + $ringkasan['cuti'], '#7097da'],
        ['Tanpa ket.', $ringkasan['alpa'], '#d86260'],
    ];
    $total = array_sum(array_column($segmen, 1));
    $awal = 0;
@endphp
<div class="rekap-bulan">
    <div class="rekap-cincin">
        <svg viewBox="0 0 120 120" aria-hidden="true" fill="none" stroke-width="12">
            <circle cx="60" cy="60" r="52" stroke="var(--dashboard-subtle)" />
            @foreach ($segmen as [$label, $nilai, $warna])
                @if ($nilai > 0)
                    @php $bagian = $nilai * 100 / $total; @endphp
                    <circle pathLength="100" cx="60" cy="60" r="52" stroke="{{ $warna }}"
                        stroke-dasharray="{{ $nilai === $total ? 100 : $bagian - 0.75 }} 100"
                        stroke-dashoffset="{{ -$awal }}" />
                    @php $awal += $bagian; @endphp
                @endif
            @endforeach
        </svg>
        <strong>{{ $total }}</strong>
        <span>hari tercatat</span>
    </div>
    <div class="rekap-rincian">
        @foreach ($segmen as [$label, $nilai, $warna])
            <div><i style="background:{{ $warna }}"></i>{{ $label }}<b>{{ $nilai }}</b></div>
        @endforeach
    </div>
</div>
<p class="dashboard-muted mt-2">Hadir {{ $ringkasan['hadir'] }} hari, termasuk {{ $ringkasan['terlambat'] }} hari terlambat.</p>
