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
            show('Mencari lokasi Anda… Pilih Izinkan jika diminta.');
            const {coords} = await new Promise((resolve, reject) =>
                navigator.geolocation.getCurrentPosition(resolve, reject,
                    {enableHighAccuracy:true, maximumAge:0, timeout:18000}));
            const data = {
                jenis: @json($jenis), tanggal: @json(now()->toDateString()),
                lokasi: coords.latitude + ',' + coords.longitude, akurasi: coords.accuracy
            };
            if (field) data[field] = note.value.trim();
            show('Memeriksa lokasi dan menyimpan presensi…');
            const response = await fetch(@json(route('presensi.gps')), {
                method:'POST', headers:{'Accept':'application/json','Content-Type':'application/json',
                    'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},
                body:JSON.stringify(data)
            });
            if ([401,419].includes(response.status)) return show('Sesi berakhir. Muat ulang dan masuk kembali.', true);
            if (response.status === 429) return show('Terlalu banyak percobaan. Tunggu satu menit.', true);
            const result = await response.json();
            if (response.ok && result.ok) {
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
                note.focus();
            }
        } catch (e) {
            show([1,2,3].includes(e.code) ? window.pesanLokasi(e) :
                'Status belum dapat dipastikan. Muat ulang dashboard untuk memeriksa presensi.', true);
        } finally {
            if (!saved) busy = button.disabled = false;
        }
    };
})();
</script>
