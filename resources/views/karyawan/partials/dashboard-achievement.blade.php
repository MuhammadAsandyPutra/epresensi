<section class="dashboard-card dashboard-achievement" data-dashboard-achievement aria-labelledby="judul-achievement">
    <div class="dashboard-heading">
        <div class="dashboard-section-title">
            <span class="dashboard-feature-icon"><ion-icon name="trophy-outline" aria-hidden="true"></ion-icon></span>
            <div>
                <h2 id="judul-achievement">Pencapaian saya</h2>
                <p class="dashboard-muted">Konsistensi kehadiran Anda</p>
            </div>
        </div>
        <a class="dashboard-text-link" href="{{ route('histori') }}#pencapaian">Lihat badge <ion-icon name="chevron-forward-outline" aria-hidden="true"></ion-icon></a>
    </div>
    <div data-achievement-loading class="dashboard-feed-skeleton" aria-hidden="true"><span></span><span></span><span style="width:55%"></span></div>
    <div data-achievement-content hidden>
        <div class="dashboard-achievement-stats">
            <div>@include('karyawan.partials.api-streak')<strong data-achievement-streak>—</strong><span>Streak kehadiran</span></div>
            <div><ion-icon name="time-outline" aria-hidden="true"></ion-icon><strong data-achievement-punctual>—</strong><span>Streak tepat waktu</span></div>
            <div><ion-icon name="medal-outline" aria-hidden="true"></ion-icon><strong data-achievement-count>—</strong><span>Badge diraih</span></div>
        </div>
        <div class="dashboard-achievement-latest" role="status">
            <span class="medali-baru" aria-hidden="true" hidden><ion-icon></ion-icon></span>
            <span data-achievement-latest></span>
        </div>
    </div>
    <p class="dashboard-muted dashboard-achievement-status" data-achievement-status role="status">Buka koleksi badge untuk melihat pencapaian.</p>
    <button type="button" class="dashboard-retry" data-achievement-retry hidden>Coba lagi</button>
</section>
