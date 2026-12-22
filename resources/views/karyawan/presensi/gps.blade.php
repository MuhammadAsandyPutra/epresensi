@include('karyawan.presensi.proses')
<section style="padding:14px;border:1px solid #cce6dc;background:#f7fcfa;border-radius:16px;margin-bottom:14px">
    <strong style="color:#175849">Absen langsung di kantor</strong>
    <p id="gps-info" role="status" style="font-size:13px;line-height:1.5;color:#385850;margin:6px 0 12px">
        Tanpa QR atau foto. Pilih Izinkan saat diminta agar lokasi bisa diperiksa.
    </p>
    <div id="gps-extra" hidden>
        <label for="gps-note" id="gps-label"></label>
        <textarea id="gps-note" class="form-control mb-2" maxlength="500" rows="2"></textarea>
    </div>
    <button type="button" id="absen-gps" class="tombol-hijau {{ $jenis === 'pulang' ? 'merah' : '' }}" style="width:100%;border:0">
        <ion-icon name="location-outline"></ion-icon> Absen {{ ucfirst($jenis) }}
    </button>
    @include('karyawan.presensi.bantuan-lokasi')
</section>
<div class="text-center text-muted mb-2" style="font-size:12px">atau gunakan cara lain</div>
<script>
(() => {
    const button = document.getElementById('absen-gps');
    const info = document.getElementById('gps-info');
    const note = document.getElementById('gps-note');
    const extra = document.getElementById('gps-extra');
    const proses = window.ProsesPresensi;
    let field, busy = false;
    function show(message, error = false) {
        info.textContent = message;
        info.style.color = error ? '#993814' : '#175849';
    }
    function blocked() {
        show(window.pesanLokasi({code:1}), true);
    }
    if (!window.isSecureContext || !navigator.geolocation) {
        show('Buka situs melalui HTTPS di Chrome atau Safari agar lokasi dapat dibaca.', true);
        button.disabled = true;
        return;
    }
    if (navigator.permissions?.query) {
        navigator.permissions.query({name:'geolocation'}).then(permission => {
            function update() {
                if (busy) return;
                if (permission.state === 'denied') blocked();
                else if (permission.state === 'granted') show('Izin lokasi aktif. Radius diperiksa saat Anda menekan tombol. Tanpa QR atau foto.');
                else show('Pilih Izinkan saat diminta untuk absen tanpa QR atau foto.');
            }
            update();
            permission.onchange = update;
        }).catch(() => {});
    }
    button.onclick = async () => {
        if (busy) return;
        if (field && note.value.trim().length < 5) {
            show('Isi keterangan minimal 5 karakter.', true);
            note.focus();
            return;
        }
        busy = button.disabled = true;
        let saved = false;
        try {
            proses.tampil('Mencari lokasi…', 'Pilih Izinkan jika browser meminta akses lokasi.');
            const {coords} = await new Promise((resolve, reject) => {
                // Timeout GPS bawaan tidak selalu menghitung waktu menunggu izin.
                const batas = setTimeout(() => reject({code: 3}), 25000);
                navigator.geolocation.getCurrentPosition(
                    p => { clearTimeout(batas); resolve(p); },
                    e => { clearTimeout(batas); reject(e); },
                    {enableHighAccuracy:true, maximumAge:0, timeout:18000}
                );
            });
            const data = {
                jenis: @json($jenis), tanggal: @json(now()->toDateString()),
                lokasi: coords.latitude + ',' + coords.longitude, akurasi: coords.accuracy
            };
            if (field) data[field] = note.value.trim();
            const result = await proses.simpan(@json(route('presensi.gps')), data);
            if (result.ok) {
                proses.tampil('Presensi berhasil', result.pesan, 'sukses');
                saved = true;
                show(result.pesan);
                setTimeout(() => location.reload(), 2200);
                return;
            }
            show(result.pesan || result.message || 'Presensi belum tersimpan. Coba lagi.', true);
            if (['lembur','pulang_cepat'].includes(result.kode)) {
                const early = result.kode === 'pulang_cepat';
                field = early ? 'alasan_pulang_cepat' : 'keterangan_lembur';
                document.getElementById('gps-label').textContent = early ? 'Alasan pulang lebih awal' : 'Keterangan lembur';
                extra.hidden = false;
                proses.tutup();
                note.focus();
            }
        } catch (e) {
            show([1,2,3].includes(e.code) ? window.pesanLokasi(e) :
                'Status belum dapat dipastikan. Muat ulang dashboard untuk memeriksa presensi.', true);
        } finally {
            if (!saved) {
                busy = button.disabled = false;
                proses.tutup();
            }
        }
    };
})();
</script>
