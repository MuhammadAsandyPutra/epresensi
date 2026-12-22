<section id="pencapaian" class="histori-achievement kartu" aria-labelledby="judul-pencapaian">
    <div class="histori-section-title">
        <h2 id="judul-pencapaian">Koleksi badge</h2>
        <span class="status-chip chip-success">{{ $pencapaian['jumlah'] }}/{{ $pencapaian['total'] }} diraih</span>
    </div>
    <p class="histori-muted">Pilih badge untuk melihat syarat dan progres pencapaian Anda.</p>

    @if ($pencapaian['baru'])
        <div class="achievement-notice" role="status" data-badge-baru>
            <span class="medali-baru" aria-hidden="true"><ion-icon name="{{ $pencapaian['baru'][0]['ikon'] }}"></ion-icon></span>
            <div><strong>Selamat, pencapaian baru tercatat!</strong><p>{{ implode(', ', array_column($pencapaian['baru'], 'nama')) }}</p></div>
        </div>
    @endif

    <div class="achievement-grid">
        @foreach ($pencapaian['badge'] as $badge)
            <details class="achievement-badge {{ $badge['terbuka'] ? 'is-earned' : 'is-locked' }}">
                <summary>
                    <span class="achievement-emblem" aria-hidden="true" @if ($badge['baru']) data-badge-baru @endif>
                        <ion-icon name="{{ $badge['ikon'] }}"></ion-icon>
                        @unless ($badge['terbuka'])
                            <ion-icon class="achievement-lock" name="lock-closed"></ion-icon>
                        @endunless
                    </span>
                    <strong>{{ $badge['nama'] }}</strong>
                    <span class="status-chip chip-{{ $badge['terbuka'] ? 'success' : 'secondary' }}">{{ $badge['terbuka'] ? 'Diraih' : 'Terkunci' }}</span>
                    <span class="achievement-view">Lihat detail <ion-icon name="chevron-down-outline" aria-hidden="true"></ion-icon></span>
                </summary>
                <div class="achievement-detail">
                    <p>{{ $badge['deskripsi'] }}</p>
                    @if ($badge['terbuka'])
                        <strong class="achievement-earned-date">Diraih {{ \Illuminate\Support\Carbon::parse($badge['tanggal'])->translatedFormat('d F Y') }}</strong>
                    @else
                        @if ($badge['metrik'] === 'bulan')
                            <small>Progres bulan berjalan · badge diberikan setelah bulan berakhir.</small>
                        @endif
                        @if ($badge['target'] > 0)
                            <div class="achievement-progress-label"><span>{{ $badge['progres'] }}/{{ $badge['target'] }} hari</span><strong>{{ $badge['persen'] }}%</strong></div>
                            <progress max="100" value="{{ $badge['persen'] }}" aria-label="Progres {{ $badge['nama'] }}"></progress>
                        @else
                            <p>Tidak ada jadwal wajib pada bulan berjalan.</p>
                        @endif
                    @endif
                </div>
            </details>
        @endforeach
    </div>
    <p class="histori-muted achievement-footnote">Badge diberikan berdasarkan data presensi sah. Koreksi data dapat memperbarui pencapaian. Tidak memengaruhi KPI.</p>
</section>
