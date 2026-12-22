@php
    $aktif = $streak['kehadiran'];
    $target = $aktif < 5 ? 5 : ($aktif < 10 ? 10 : (intdiv($aktif, 10) + 1) * 10);
@endphp
<section class="histori-streak" aria-labelledby="histori-streak-title">
    <div class="histori-streak-main">
        <div class="histori-streak-top">
            <div>
                <div class="histori-streak-eyebrow">PENCAPAIAN PRIBADI · SAAT INI</div>
                <h2 id="histori-streak-title">Streak kehadiran</h2>
                <div class="histori-streak-number">{{ $aktif }} <small>hari kerja</small></div>
                <p>Rekor terbaik: {{ $streak['kehadiran_terbaik'] }} hari kerja</p>
            </div>
            <div class="histori-flame" aria-hidden="true">
                @include('karyawan.partials.api-streak')
            </div>
        </div>
        <div class="histori-streak-progress-label">
            <span>Target berikutnya: {{ $target }} hari</span>
            <strong>{{ $aktif }}/{{ $target }}</strong>
        </div>
        <progress max="{{ $target }}" value="{{ $aktif }}" aria-label="Progres streak kehadiran"></progress>
        <p class="histori-streak-message">{{ $aktif > 0 ? 'Pertahankan konsistensi Anda!' : 'Mulai dengan presensi masuk dan pulang yang lengkap.' }}</p>
    </div>
    <div class="histori-streak-secondary">
        <div class="histori-streak-metric">
            <ion-icon name="time-outline" aria-hidden="true"></ion-icon>
            <span>Streak tepat waktu</span>
            <strong>{{ $streak['tepat_waktu'] }} <small>hari</small></strong>
            <span>Rekor: {{ $streak['tepat_waktu_terbaik'] }} hari</span>
        </div>
        <div class="histori-streak-metric">
            <ion-icon name="checkmark-done-outline" aria-hidden="true"></ion-icon>
            <span>Total presensi lengkap</span>
            <strong>{{ $streak['total_lengkap'] }} <small>hari</small></strong>
            <span>Sejak presensi pertama</span>
        </div>
    </div>
    <details class="histori-streak-help">
        <summary>Bagaimana streak dihitung?</summary>
        <p>Presensi masuk dan pulang yang lengkap menambah streak kehadiran. Streak tepat waktu juga mensyaratkan datang tepat waktu sesuai toleransi jadwal kerja.</p>
        <p>Libur, hari tanpa jadwal, serta izin, sakit dan cuti yang disetujui tidak menambah atau memutus streak. Alpa dan presensi tidak lengkap pada hari yang telah berakhir mereset streak. Koreksi dan persetujuan presensi dihitung ulang otomatis.</p>
        <p>Angka ini dihitung sampai hari ini, tidak mengikuti filter bulan. Streak adalah apresiasi pribadi, bukan nilai KPI.</p>
    </details>
</section>
