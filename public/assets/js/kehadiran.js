(() => {
    'use strict';
    const root = document.getElementById('kehadiran');
    const alat = root.querySelector('.kh-alat');
    if (!alat) return;
    alat.hidden = false;
    const cari = root.querySelector('#kh-cari');
    const tab = [...root.querySelectorAll('[data-tab]')];
    const kelompok = [...root.querySelectorAll('[data-kelompok]')];
    let pilih = 'semua';

    const saring = () => {
        const kata = cari.value.trim().toLowerCase();
        let ada = false;
        kelompok.forEach(bagian => {
            let tampil = 0;
            bagian.querySelectorAll('li').forEach(orang => {
                orang.hidden = !orang.dataset.nama.includes(kata);
                if (!orang.hidden) tampil++;
            });
            bagian.querySelector('h2 span').textContent = tampil;
            bagian.hidden = !tampil || (pilih !== 'semua' && pilih !== bagian.dataset.kelompok);
            ada ||= !bagian.hidden;
        });
        root.querySelector('#kh-kosong').hidden = ada;
    };
    tab.forEach(tombol => tombol.addEventListener('click', () => {
        pilih = tombol.dataset.tab;
        tab.forEach(t => t.setAttribute('aria-pressed', String(t === tombol)));
        saring();
    }));
    cari.addEventListener('input', saring);
    saring(); // browser dapat memulihkan isi pencarian saat kembali ke halaman
})();
