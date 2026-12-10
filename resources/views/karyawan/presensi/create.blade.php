@extends('layouts.karyawan')

@section('judul', 'Presensi')
@section('header', $sesi['sudahMasuk'] ? 'Presensi Pulang' : 'Presensi Masuk')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
{{-- Karyawan biasa (QR aktif) dianjurkan memindai QR kantor; karyawan lapangan tidak melihat tautan ini. --}}
@if ($tombol['qr'] && ! $sesi['selesai'])
    <div class="px-3 pt-2 text-center" style="font-size:13px">Presensi harian di kantor dilakukan dengan memindai QR kantor.<br><a href="{{ route('presensi.qr') }}"><ion-icon name="qr-code-outline"></ion-icon> Presensi dengan QR (tanpa foto)</a></div>
@endif
@php
    $kantor = $daftarCabang->map(function ($cabang) {
        $koordinat = $cabang->koordinat();

        return $koordinat ? ['lat' => $koordinat[0], 'lng' => $koordinat[1], 'radius' => (int) $cabang->radius_cabang] : null;
    })->filter()->values();
    $selesai = $sesi['selesai'];
    $bolehLuar = (bool) $karyawan->boleh_presensi_luar;
    // Tugas luar disetujui / boleh presensi luar kantor: lokasi kantor tidak wajib.
    $bisa = ($kantor->isNotEmpty() || $tugasLuar || $bolehLuar) && $jamKerja && ! $selesai;
@endphp

<div class="px-3 pt-2">
    @if ($daftarCabang->isNotEmpty())
        <p class="small text-muted mb-2">Kantor presensi hari ini <strong>{{ $daftarCabang->pluck('nama_cabang')->join(', ') }}</strong></p>
    @endif
    @if ($tugasLuar)
        <div class="alert" style="background:#f4eefb;color:#6b3fa0"><strong>Tugas luar disetujui:</strong> {{ $tugasLuar->lokasi_tugas }}. Presensi dari lokasi tugas; radius kantor tidak berlaku, selfie dan GPS tetap dicatat.</div>
    @endif
    @if ($bolehLuar && ! $tugasLuar && ! $selesai)
        <div class="alert" style="background:#fff6e5;color:#8a5a00">Anda boleh presensi dari luar kantor. Di luar radius kantor, presensi <strong>ditahan</strong> sampai disetujui Direksi dan Anda diminta mengisi tujuan.</div>
    @endif
    @if (! $tugasLuar && ! $bolehLuar && $kantor->isEmpty())
        <div class="alert alert-danger">Lokasi kantor Anda belum diatur. Hubungi HR.</div>
    @elseif (! $jamKerja)
        <div class="alert alert-warning">Hari ini bukan hari kerja Anda (libur / di luar jadwal).</div>
    @elseif ($selesai)
        <div class="alert alert-success">Presensi hari ini sudah lengkap: masuk {{ \App\Support\Waktu::hm($sesi['jamIn']) }}, pulang {{ \App\Support\Waktu::hm($sesi['jamOut']) }}.@if ($sesi['tahan']) Presensi dari luar kantor <strong>ditahan</strong>, menunggu review Direksi.@endif</div>
    @endif

    @if ($bisa)
        <div class="small text-muted mb-2">
            {{ $jamKerja->nama_jam_kerja }} · masuk {{ \App\Support\Waktu::hm($jamKerja->jam_masuk) }}
            (presensi {{ \App\Support\Waktu::hm($jamKerja->awal_jam_masuk) }}–{{ \App\Support\Waktu::hm($jamKerja->akhir_jam_masuk) }}) ·
            pulang {{ \App\Support\Waktu::hm($jamKerja->jam_pulang) }}
        </div>

        <div class="video-selfie">
            <video id="video" autoplay playsinline muted></video>
            <div class="info"><span id="jam">--:--:--</span><br>{{ now()->translatedFormat('d M Y') }}</div>
        </div>

        <div id="statusGps" class="status-gps cari"><ion-icon name="locate-outline"></ion-icon><span id="teksGps">Mencari lokasi Anda…</span></div>
        <div id="peta"></div>

        <button id="tombol" type="button" class="btn btn-primary btn-block btn-lg mt-3" disabled>
            <ion-icon name="camera-outline"></ion-icon>
            <span id="teksTombol">{{ $sesi['sudahMasuk'] ? 'Presensi Pulang' : 'Presensi Masuk' }}</span>
        </button>
        <p class="text-center text-muted mt-2" style="font-size:12px">Foto selfie diambil langsung dari kamera. Pastikan wajah terlihat jelas.</p>
    @endif
</div>
@endsection

@if ($bisa)
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    const KANTOR = @json($kantor);
    const awal = KANTOR[0];
    const TUGAS_LUAR = @json((bool) $tugasLuar);
    const BOLEH_LUAR = @json($bolehLuar);   // di luar radius = presensi ditahan, bukan ditolak
    const AKURASI_MAKS = {{ (int) $akurasiMaks }};
    const URL_SIMPAN = @json(route('presensi.store'));
    const URL_BERANDA = @json(route('dashboard'));
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;

    const video = document.getElementById('video');
    const tombol = document.getElementById('tombol');
    const kotakGps = document.getElementById('statusGps');
    const teksGps = document.getElementById('teksGps');
    let posisi = null, kameraSiap = false, mengirim = false;

    // Jam digital
    setInterval(() => { document.getElementById('jam').textContent = new Date().toLocaleTimeString('id-ID', { hour12: false }); }, 1000);

    // Peta (hanya tampilan; validasi jarak sebenarnya dilakukan di server)
    const peta = L.map('peta', { zoomControl: false }).setView(awal ? [awal.lat, awal.lng] : [-2.5, 118], awal ? 17 : 5);
    const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(peta);
    window.PresensiSkeleton?.pantauPeta(document.getElementById('peta'), tiles);
    if (!TUGAS_LUAR) {
        KANTOR.forEach(kantor => {
            L.circle([kantor.lat, kantor.lng], { color: '#174d37', fillColor: '#174d37', fillOpacity: .2, radius: kantor.radius }).addTo(peta);
        });
    }
    let penanda = null;

    function jarak(lat1, lng1, lat2, lng2) {
        const R = 6371000, r = Math.PI / 180, dLat = (lat2 - lat1) * r, dLng = (lng2 - lng1) * r;
        const a = Math.sin(dLat / 2) ** 2 + Math.cos(lat1 * r) * Math.cos(lat2 * r) * Math.sin(dLng / 2) ** 2;
        return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
    }

    function setStatus(kelas, ikon, teks) {
        kotakGps.className = 'status-gps ' + kelas;
        kotakGps.querySelector('ion-icon').setAttribute('name', ikon);
        teksGps.textContent = teks;
    }

    function perbarui() {
        tombol.disabled = !(posisi && kameraSiap && posisi.dalam && posisi.akurat) || mengirim;
    }

    function padaPosisi(p) {
        const kantorTerurut = KANTOR.map(kantor => ({
            ...kantor, jarak: jarak(p.coords.latitude, p.coords.longitude, kantor.lat, kantor.lng)
        })).sort((a, b) => a.jarak - b.jarak);
        const kantor = kantorTerurut.find(k => k.jarak <= k.radius) ?? kantorTerurut[0];
        const d = kantor?.jarak ?? null;
        // Tugas luar: radius kantor dilewati (server tetap memvalidasi akurasi, jam, dan foto).
        const diLuar = !TUGAS_LUAR && (d === null || d > kantor.radius);
        posisi = { lat: p.coords.latitude, lng: p.coords.longitude, akurasi: p.coords.accuracy, dalam: TUGAS_LUAR || BOLEH_LUAR || !diLuar, akurat: p.coords.accuracy <= AKURASI_MAKS };

        if (!penanda) { penanda = L.marker([posisi.lat, posisi.lng]).addTo(peta); } else { penanda.setLatLng([posisi.lat, posisi.lng]); }
        if (kantor && !TUGAS_LUAR) {
            peta.fitBounds(L.latLngBounds([[posisi.lat, posisi.lng], [kantor.lat, kantor.lng]]).pad(.4), { maxZoom: 18 });
        } else {
            peta.setView([posisi.lat, posisi.lng], 17);
        }

        if (!posisi.akurat) setStatus('cari', 'warning-outline', 'Akurasi GPS ' + Math.round(posisi.akurasi) + ' m (maks ' + AKURASI_MAKS + ' m). Pindah ke area terbuka…');
        else if (TUGAS_LUAR) setStatus('ok', 'navigate-outline', 'Mode tugas luar: lokasi Anda terbaca (akurasi ' + Math.round(posisi.akurasi) + ' m).');
        else if (BOLEH_LUAR && diLuar) setStatus('cari', 'alert-circle-outline', 'Anda di luar area kantor' + (d !== null ? ' (' + d + ' m)' : '') + '. Presensi akan DITAHAN sampai disetujui Direksi.');
        else if (!posisi.dalam) setStatus('salah', 'close-circle-outline', 'Anda ' + d + ' m dari kantor. Radius maksimal ' + kantor.radius + ' m.');
        else setStatus('ok', 'checkmark-circle-outline', 'Di dalam area kantor (' + d + ' m, akurasi ' + Math.round(posisi.akurasi) + ' m).');
        perbarui();
    }

    function galatGps(e) {
        const pesan = e.code === 1 ? 'Izin lokasi ditolak. Aktifkan izin lokasi untuk situs ini di pengaturan browser.' : 'Lokasi tidak dapat dibaca. Pastikan GPS aktif.';
        setStatus('salah', 'close-circle-outline', pesan);
    }

    if (navigator.geolocation) {
        const idPantau = navigator.geolocation.watchPosition(padaPosisi, galatGps, { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 });
        window.addEventListener('pagehide', () => navigator.geolocation.clearWatch(idPantau));
    } else {
        setStatus('salah', 'close-circle-outline', 'Perangkat/browser tidak mendukung GPS.');
    }

    // Kamera depan
    const bingkaiKamera = video.closest('.video-selfie');
    const statusKamera = aktif => window.PresensiSkeleton?.loading(bingkaiKamera, aktif);
    statusKamera(true);
    video.addEventListener('loadeddata', () => statusKamera(false), { once: true });
    video.addEventListener('playing', () => statusKamera(false), { once: true });
    video.addEventListener('error', () => statusKamera(false), { once: true });
    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 720 }, height: { ideal: 960 } }, audio: false })
            .then(s => { video.srcObject = s; video.onloadedmetadata = () => { kameraSiap = true; perbarui(); }; window.addEventListener('pagehide', () => s.getTracks().forEach(t => t.stop())); })
            .catch(() => {
                statusKamera(false);
                Swal.fire({ icon: 'error', title: 'Kamera tidak bisa diakses', text: 'Izinkan akses kamera untuk situs ini lalu muat ulang halaman.' });
            });
    } else {
        statusKamera(false);
        Swal.fire({ icon: 'error', title: 'Kamera tidak didukung', text: 'Gunakan browser terbaru dan buka lewat HTTPS.' });
    }

    function ambilFoto() {
        const lebar = 480, tinggi = Math.round(lebar * video.videoHeight / video.videoWidth);
        const kanvas = document.createElement('canvas');
        kanvas.width = lebar; kanvas.height = tinggi;
        kanvas.getContext('2d').drawImage(video, 0, 0, lebar, tinggi);
        return kanvas.toDataURL('image/jpeg', 0.8);
    }

    const TEKS_TOMBOL = @json($sesi['sudahMasuk'] ? 'Presensi Pulang' : 'Presensi Masuk');
    let fotoTerakhir = null;
    let jawaban = {}; // isian yang diminta server: keterangan_lembur / alasan_pulang_cepat / alasan_luar_kantor

    // Pertanyaan yang dapat diajukan server sebelum presensi diterima (kode galat -> isian).
    const MINTA = {
        lembur: { kolom: 'keterangan_lembur', judul: 'Keterangan lembur', isi: 'Tulis pekerjaan yang dilakukan selama lembur' },
        pulang_cepat: { kolom: 'alasan_pulang_cepat', judul: 'Alasan pulang lebih awal', isi: 'Mis. anak sakit, keperluan keluarga mendesak' },
        luar_kantor: { kolom: 'alasan_luar_kantor', judul: 'Tujuan di luar kantor', isi: 'Mis. menagih angsuran nasabah di Pasar X' },
    };

    function selesaiKirim() {
        mengirim = false;
        document.getElementById('teksTombol').textContent = TEKS_TOMBOL;
        perbarui();
    }

    async function kirim() {
        mengirim = true; perbarui();
        document.getElementById('teksTombol').textContent = 'Mengirim…';

        try {
            const res = await fetch(URL_SIMPAN, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify({ lokasi: posisi.lat + ',' + posisi.lng, akurasi: posisi.akurasi, foto: fotoTerakhir, ...jawaban }),
            });
            const json = await res.json().catch(() => ({}));

            if (res.ok && json.ok) {
                await Swal.fire({
                    icon: json.ditahan ? 'info' : 'success',
                    title: json.ditahan ? 'Presensi Ditahan' : (json.jenis === 'masuk' ? 'Presensi Masuk Berhasil' : 'Presensi Pulang Berhasil'),
                    text: json.pesan,
                    timer: json.ditahan ? undefined : 2800, showConfirmButton: !!json.ditahan, confirmButtonText: 'Mengerti',
                });
                location.href = URL_BERANDA;
                return;
            }

            // Server meminta keterangan (lembur / pulang awal / tujuan luar kantor): tanyakan, lalu kirim ulang foto yang sama.
            if (MINTA[json.kode]) {
                const m = MINTA[json.kode];                  // `mengirim` tetap true selama kotak isian terbuka
                const hasil = await Swal.fire({
                    icon: 'question', title: m.judul, text: json.pesan,
                    input: 'textarea', inputPlaceholder: m.isi, inputAttributes: { maxlength: 500 }, inputValue: jawaban[m.kolom] || '',
                    showCancelButton: true, confirmButtonText: 'Lanjutkan', cancelButtonText: 'Batal',
                    inputValidator: (v) => (!v || v.trim().length < 5) ? 'Minimal 5 karakter.' : null,
                });
                if (hasil.isConfirmed) { jawaban[m.kolom] = hasil.value.trim(); return kirim(); }
                selesaiKirim();                              // dibatalkan
                return;
            }

            Swal.fire({ icon: 'error', title: 'Presensi gagal', text: json.pesan || json.message || 'Terjadi kesalahan. Coba lagi.' });
        } catch (e) {
            Swal.fire({ icon: 'error', title: 'Tidak ada koneksi', text: 'Periksa jaringan Anda lalu coba lagi.' });
        }
        selesaiKirim();
    }

    tombol.addEventListener('click', () => {
        if (!posisi || mengirim) return;
        fotoTerakhir = ambilFoto();
        jawaban = {};
        kirim();
    });
})();
</script>
@endpush
@endif
