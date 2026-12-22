(() => {
    'use strict';
    const dialog = document.getElementById('proses-presensi');
    // Letakkan di luar kartu dashboard agar tidak terpotong saat browser memakai fallback.
    document.body.append(dialog);
    const judul = dialog.querySelector('#proses-judul'), pesan = dialog.querySelector('#proses-pesan');
    const ikon = dialog.querySelector('#proses-ikon'), aksi = dialog.querySelector('#proses-aksi');
    const batal = dialog.querySelector('#proses-batal'), lanjut = dialog.querySelector('#proses-lanjut');
    const form = dialog.querySelector('form'), input = form.querySelector('textarea');
    const pemindai = dialog.querySelector('#wadah-pemindai');
    const native = typeof dialog.showModal === 'function';
    let latar = [];
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        if (!aksi.hidden && !batal.hidden) batal.click();
    });

    function tampil(teks, detail = 'Mohon tunggu sebentar.', mode = 'proses') {
        judul.textContent = teks;
        pesan.textContent = detail;
        ikon.hidden = !['proses', 'sukses'].includes(mode);
        ikon.classList.toggle('sukses', mode === 'sukses');
        ikon.textContent = mode === 'sukses' ? '✓' : '';
        form.hidden = mode !== 'tanya';
        form.querySelector('small').hidden = true;
        if (pemindai) pemindai.hidden = mode !== 'pindai';
        aksi.hidden = !['tanya', 'pindai', 'pesan'].includes(mode);
        batal.hidden = mode === 'pesan';
        lanjut.hidden = mode === 'pindai';
        lanjut.textContent = mode === 'pesan' ? 'Mengerti' : 'Lanjutkan';
        dialog.setAttribute('aria-modal', 'true');
        document.documentElement.classList.add('presensi-sibuk');
        if (dialog.hasAttribute('open')) return;
        if (native) dialog.showModal();
        else {
            latar = Array.from(document.body.children).filter(el => el !== dialog && !el.hasAttribute('inert'));
            latar.forEach(el => el.setAttribute('inert', ''));
            dialog.classList.add('fallback');
            dialog.setAttribute('open', '');
        }
    }

    function tutup() {
        if (native && dialog.open) dialog.close();
        dialog.removeAttribute('open');
        dialog.removeAttribute('aria-modal');
        document.documentElement.classList.remove('presensi-sibuk');
        latar.forEach(el => el.removeAttribute('inert'));
        latar = [];
        input.value = '';
        batal.onclick = form.onsubmit = null;
    }

    // Browser lama tanpa showModal atau inert juga harus memblokir interaksi di belakang kartu.
    if (!native) {
        for (const jenis of ['click', 'keydown', 'touchstart', 'pointerdown']) {
            document.addEventListener(jenis, event => {
                if (!dialog.hasAttribute('open') || dialog.contains(event.target)) return;
                event.preventDefault();
                event.stopImmediatePropagation();
            }, {capture: true, passive: false});
        }
    }

    function konfirmasi(teks, detail, pertanyaan, nilai = '') {
        input.required = !!pertanyaan;
        input.value = nilai;
        input.placeholder = pertanyaan?.isi || '';
        tampil(teks, detail, pertanyaan ? 'tanya' : 'pesan');
        (pertanyaan ? input : lanjut).focus();
        return new Promise(resolve => {
            batal.onclick = () => resolve(null);
            form.onsubmit = event => {
                event.preventDefault();
                if (pertanyaan && input.value.trim().length < 5) {
                    form.querySelector('small').hidden = false;
                    input.focus();
                    return;
                }
                resolve(input.value.trim());
            };
        });
    }

    const tidakPasti = 'Status belum dapat dipastikan. Periksa riwayat presensi sebelum mencoba lagi.';
    async function simpan(url, data) {
        tampil('Menyimpan presensi…', 'Lokasi dan data presensi sedang diperiksa.');
        const controller = new AbortController();
        const batas = setTimeout(() => controller.abort(), 30000);
        try {
            const res = await fetch(url, {
                method: 'POST', signal: controller.signal,
                headers: {'Content-Type':'application/json', Accept:'application/json',
                    'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},
                body: JSON.stringify(data)
            });
            if ([401,419].includes(res.status)) return {pesan: 'Sesi berakhir. Muat ulang dan masuk kembali.'};
            if (res.status === 429) return {pesan: 'Terlalu banyak percobaan. Tunggu satu menit.'};
            const hasil = await res.json();
            return {...hasil, ok: res.ok && hasil.ok === true};
        } finally {
            clearTimeout(batas);
        }
    }

    // Foto atau token QR tetap sama selama server masih meminta keterangan.
    async function kirim(url, data, pertanyaan, beranda) {
        try {
            while (true) {
                const hasil = await simpan(url, data);
                if (hasil.ok) {
                    if (hasil.ditahan) await konfirmasi('Presensi Ditahan', hasil.pesan);
                    else {
                        tampil(hasil.jenis === 'masuk' ? 'Presensi Masuk Berhasil' : 'Presensi Pulang Berhasil', hasil.pesan, 'sukses');
                        await new Promise(resolve => setTimeout(resolve, 2200));
                    }
                    tampil('Membuka beranda…');
                    location.href = beranda;
                    return true;
                }
                const m = pertanyaan[hasil.kode];
                if (!m) {
                    await konfirmasi('Presensi gagal', hasil.pesan || hasil.message || tidakPasti);
                    break;
                }
                const nilai = await konfirmasi(m.judul, hasil.pesan, m, data[m.kolom]);
                if (nilai === null) break;
                data[m.kolom] = nilai;
            }
        } catch {
            await konfirmasi('Periksa koneksi Anda', tidakPasti);
        }
        tutup();
        return false;
    }

    function pindai(saatBatal) {
        tampil('Pindai QR kantor', 'Arahkan kamera ke kode QR.', 'pindai');
        batal.onclick = saatBatal;
        return pemindai;
    }

    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        // Muat sesi terkini tanpa mengirim ulang token QR dari URL lama.
        if (pemindai) location.replace(location.pathname);
        else if (dialog.open || document.getElementById('video')) location.reload();
    });
    window.ProsesPresensi = {tampil, tutup, simpan, kirim, pindai};
})();
