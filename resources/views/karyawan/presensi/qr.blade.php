@extends('layouts.karyawan')

@section('judul', 'Presensi QR')
@section('header', $sesi['sudahMasuk'] ? 'Presensi Pulang (QR)' : 'Presensi Masuk (QR)')

@section('content')
@include('karyawan.presensi.proses')
@php $selesai = $sesi['selesai']; @endphp
<div class="px-3 pt-2">
    @if ($daftarCabang->isNotEmpty())
        <p class="small text-muted mb-2">Kantor presensi hari ini <strong>{{ $daftarCabang->pluck('nama_cabang')->join(', ') }}</strong></p>
    @endif
    @if ($selesai)
        <div class="alert alert-success">Presensi hari ini sudah lengkap: masuk {{ \App\Support\Waktu::hm($sesi['jamIn']) }}, pulang {{ \App\Support\Waktu::hm($sesi['jamOut']) }}.</div>
    @endif

    <div class="kartu text-center" style="margin-top:12px">
        <div style="font-size:14px;color:var(--redam)">Pindai QR yang tampil di layar kantor. Tidak perlu foto.</div>

        <div id="statusLokasi" style="margin-top:12px;font-weight:600">Memeriksa lokasi…</div>
        @include('karyawan.presensi.bantuan-lokasi')
        <div id="info" style="font-size:13px;color:var(--redam);margin-top:4px"></div>


        @unless ($selesai)
            <button type="button" id="tombolScan" class="btn btn-primary btn-block btn-lg" style="margin-top:14px">
                <ion-icon name="qr-code-outline"></ion-icon> Mulai Pindai QR
            </button>
        @endunless
    </div>

    @if ($tombol['selfie'])
        <div class="text-center" style="margin-top:14px;font-size:13px">
            <a href="{{ route('presensi.create') }}">Gunakan presensi dengan foto</a>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(() => {
    const SELESAI = @json($selesai);
    const AKURASI_MAKS = {{ (int) $akurasiMaks }};
    const URL_SIMPAN = @json(route('presensi.qr.store'));
    const URL_BERANDA = @json(route('dashboard'));
    const proses = window.ProsesPresensi;

    // Pertanyaan yang dapat diajukan server sebelum presensi diterima (kode galat -> isian).
    const MINTA = {
        lembur: { kolom: 'keterangan_lembur', judul: 'Keterangan lembur', isi: 'Tulis pekerjaan yang dilakukan selama lembur' },
        pulang_cepat: { kolom: 'alasan_pulang_cepat', judul: 'Alasan pulang lebih awal', isi: 'Mis. anak sakit, keperluan keluarga mendesak' },
    };

    const elStatus = document.getElementById('statusLokasi'), elInfo = document.getElementById('info');
    const tombol = document.getElementById('tombolScan');
    const tokenAwal = @json($tokenAwal);
    let posisi = null, lokasiDiblokir = false, token = null, mengirim = false, pemindai = null, batasGps, nomor = 0;

    // GPS tetap berjalan sebagai bukti kehadiran, tetapi koordinat dan jarak sengaja tidak ditampilkan.
    function pantauGps() {
        if (!navigator.geolocation) { elStatus.textContent = 'Perangkat ini tidak mendukung GPS.'; return; }
        const idPantau = navigator.geolocation.watchPosition((p) => {
            lokasiDiblokir = false;
            posisi = { lat: p.coords.latitude, lng: p.coords.longitude, akurasi: p.coords.accuracy };
            elStatus.textContent = posisi.akurasi <= AKURASI_MAKS ? 'Lokasi siap ✓' : 'Mencari sinyal GPS yang lebih baik…';
            coba();
        }, e => {
            lokasiDiblokir = e.code === 1;
            posisi = null;
            elStatus.textContent = window.pesanLokasi(e);
            if (token && !mengirim) ulangi('Periksa izin lokasi, kemudian pindai ulang.');
        }, { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 });
        window.addEventListener('pagehide', () => navigator.geolocation.clearWatch(idPantau));
    }

    // QR berisi URL "…/presensi/qr?t=TOKEN"; pemindai kamera ponsel membuka URL itu, pemindai di sini mengambil parameter t.
    function ambilToken(teks) {
        try { const t = new URL(teks).searchParams.get('t'); if (t) return t; } catch (e) { /* bukan URL */ }
        return /^\d+\.[A-Za-z0-9_-]+$/.test(teks) ? teks : null;
    }

    function ulangi(pesan = '') {
        clearTimeout(batasGps);
        token = null;
        mengirim = false;
        proses.tutup();
        if (tombol) tombol.disabled = false;
        elInfo.textContent = pesan;
    }

    async function hentikan(sesi) {
        if (pemindai === sesi) pemindai = null;
        clearTimeout(sesi.batas);
        // Tunggu start() selesai sebelum melepas video agar izin kamera yang
        // terlambat tidak meninggalkan stream aktif setelah pengguna membatalkan.
        sesi.wadah.hidden = true;
        if (!sesi.siap) return;
        // start() bisa selesai sebelum video memutar bingkai pertama.
        const video = sesi.wadah.querySelector('video');
        if (video && video.readyState < 3) {
            await new Promise(resolve => {
                const batas = setTimeout(resolve, 1200);
                video.addEventListener('playing', () => {
                    clearTimeout(batas);
                    setTimeout(resolve, 0);
                }, {once: true});
            });
        }
        try {
            await sesi.kamera.stop();
        } catch {
            sesi.wadah.querySelector('video')?.srcObject?.getTracks().forEach(t => t.stop());
        } finally {
            sesi.wadah.remove();
        }
    }

    async function mulaiScan() {
        if (SELESAI || mengirim || token || pemindai) return;
        tombol.disabled = true;
        elInfo.textContent = '';
        const sesi = { wadah: document.createElement('div') };
        pemindai = sesi;
        function batal(pesan) {
            if (pemindai !== sesi) return;
            hentikan(sesi);
            ulangi(pesan);
        }
        const panel = proses.pindai(() => batal('Pemindaian dibatalkan.'));
        sesi.wadah.id = 'reader-' + (++nomor);
        panel.append(sesi.wadah);
        sesi.batas = setTimeout(() => batal('Kamera belum siap. Periksa izin kamera lalu coba lagi.'), 25000);
        try {
            sesi.kamera = new Html5Qrcode(sesi.wadah.id);
            await sesi.kamera.start({ facingMode: 'environment' }, { fps: 10 }, teks => {
                const t = ambilToken(teks);
                if (!t || pemindai !== sesi) return;
                hentikan(sesi);
                terimaToken(t);
            }, () => {});
            sesi.siap = true;
            clearTimeout(sesi.batas);
            if (pemindai !== sesi) hentikan(sesi);
        } catch {
            sesi.wadah.querySelector('video')?.srcObject?.getTracks().forEach(t => t.stop());
            sesi.wadah.remove();
            batal('Kamera tidak dapat dibuka. Izinkan akses kamera atau pindai dengan kamera ponsel.');
        }
    }

    function terimaToken(t) {
        if (lokasiDiblokir) {
            ulangi('Izinkan akses lokasi, kemudian pindai ulang.');
            return;
        }
        token = t;
        if (tombol) tombol.disabled = true;
        proses.tampil('QR terbaca', 'Menunggu lokasi akurat. Pilih Izinkan jika diminta.');
        batasGps = setTimeout(() => ulangi('Lokasi belum akurat. Periksa GPS lalu pindai ulang.'), 25000);
        coba();
    }

    async function coba() {
        if (SELESAI || mengirim || !token || !posisi || posisi.akurasi > AKURASI_MAKS) return;
        clearTimeout(batasGps);
        mengirim = true;
        const data = { token, lokasi: posisi.lat + ',' + posisi.lng, akurasi: posisi.akurasi };
        const berpindah = await proses.kirim(URL_SIMPAN, data, MINTA, URL_BERANDA);
        if (!berpindah) ulangi();
    }

    if (SELESAI) return;
    pantauGps();
    if (!navigator.geolocation) { tombol.disabled = true; return; }
    tombol.addEventListener('click', mulaiScan);
    if (tokenAwal) terimaToken(tokenAwal);
    window.addEventListener('pagehide', () => {
        if (pemindai) hentikan(pemindai);
        clearTimeout(batasGps);
    });
})();
</script>
@endpush
