(() => {
    const form = document.querySelector('form.rotasi');
    const get = id => document.getElementById('rotasi-' + id);
    const mulai = get('mulai');
    const kelompokAwal = get('awal');
    const shift = get('shift');
    const kalender = get('kalender');
    const detail = get('detail');
    const pencarian = get('cari');
    const pekerja = [...get('anggota').querySelectorAll('.rotasi-orang')];
    const libur = JSON.parse(form.dataset.libur);
    const hariMs = 86400000;
    const key = tanggal => tanggal.toISOString().slice(0, 10);
    const tanggalUtc = (tahun, bulan, hari) => new Date(Date.UTC(tahun, bulan, hari));
    const format = (tanggal, opsi) => new Intl.DateTimeFormat('id-ID', {...opsi, timeZone: 'UTC'}).format(tanggal);
    const bacaMulai = () => new Date(mulai.value + 'T00:00:00Z');
    const validMulai = tanggal => tanggal.getUTCDay() === 6 && mulai.value >= mulai.min;
    let pilihan = validMulai(bacaMulai()) ? bacaMulai() : new Date(mulai.min + 'T00:00:00Z');
    let bulan = tanggalUtc(pilihan.getUTCFullYear(), pilihan.getUTCMonth(), 1);

    function elemen(tag, teks, kelas = '') {
        const hasil = document.createElement(tag);
        hasil.textContent = teks;
        hasil.className = kelas;
        return hasil;
    }

    function jadwal(tanggal) {
        const awal = bacaMulai();
        if (!validMulai(awal) || tanggal < awal) {
            return {jenis: 'reguler', label: 'Sebelum berlaku'};
        }
        if (Object.hasOwn(libur, key(tanggal))) {
            return {jenis: 'libur', label: 'Hari libur'};
        }
        const pertama = kelompokAwal.value;
        const pekan = Math.floor((tanggal - awal) / (7 * hariMs));
        const kelompok = pekan % 2 === 0 ? pertama : (pertama === 'A' ? 'B' : 'A');
        return {jenis: kelompok, label: 'Kelompok ' + kelompok};
    }

    function label(info) {
        return elemen('span', info.label, 'rotasi-label rotasi-label-' + info.jenis);
    }

    function daftarKelompok(nama) {
        return pekerja.filter(baris => baris.querySelector('select').value === nama);
    }

    function tampilkanDetail() {
        const info = jadwal(pilihan);
        const kepala = elemen('div', '', 'rotasi-section-head');
        kepala.append(elemen('h4', format(pilihan, {weekday:'long', day:'numeric', month:'long', year:'numeric'})), label(info));
        detail.replaceChildren(kepala);
        if (info.jenis === 'libur') {
            detail.append(elemen('p', libur[key(pilihan)] || 'Tercatat di menu Hari Libur.', 'text-secondary'));
        } else if (info.jenis === 'reguler') {
            detail.append(elemen('p', 'Pratinjau dimulai dari tanggal berlaku yang dipilih.', 'text-secondary'));
        } else {
            const anggota = daftarKelompok(info.jenis);
            const jam = shift.selectedOptions[0]?.dataset.rentang || 'Pilih jam kerja';
            detail.append(elemen('p', anggota.length + ' anggota rotasi bertugas · ' + jam, 'text-secondary'));
            if (anggota.length) {
                const daftar = document.createElement('ul');
                daftar.append(...anggota.map(baris => elemen('li', baris.dataset.nama)));
                detail.append(daftar);
            }
        }
    }

    function tampilkanKalender() {
        get('bulan').textContent = format(bulan, {month:'long', year:'numeric'});
        const tahun = bulan.getUTCFullYear();
        const nomorBulan = bulan.getUTCMonth();
        const sampai = tanggalUtc(tahun, nomorBulan + 1, 0).getUTCDate();
        const sabtu = 1 + (6 - bulan.getUTCDay() + 7) % 7;
        const tombol = [];
        for (let hari = sabtu; hari <= sampai; hari += 7) {
            const tanggal = tanggalUtc(tahun, nomorBulan, hari);
            const info = jadwal(tanggal);
            const item = elemen('button', '', 'rotasi-hari');
            item.type = 'button';
            item.setAttribute('aria-pressed', String(+tanggal === +pilihan));
            item.append(elemen('span', format(tanggal, {day:'numeric', month:'short'})), label(info));
            item.addEventListener('click', () => {
                pilihan = tanggal;
                kalender.querySelector('[aria-pressed="true"]')?.setAttribute('aria-pressed', 'false');
                item.setAttribute('aria-pressed', 'true');
                tampilkanDetail();
            });
            tombol.push(item);
        }
        kalender.replaceChildren(...tombol);
        tampilkanDetail();
    }

    function pindahBulan(delta) {
        bulan = tanggalUtc(bulan.getUTCFullYear(), bulan.getUTCMonth() + delta, 1);
        pilihan = tanggalUtc(bulan.getUTCFullYear(), bulan.getUTCMonth(), 1 + (6 - bulan.getUTCDay() + 7) % 7);
        tampilkanKalender();
    }

    function jumlahKelompok() {
        get('jumlah').replaceChildren(...['A', 'B'].map(jenis => label({
            jenis,
            label: jenis + ' · ' + daftarKelompok(jenis).length,
        })));
    }

    mulai.addEventListener('change', () => {
        const tanggal = bacaMulai();
        mulai.setCustomValidity(tanggal.getUTCDay() === 6 || !mulai.value ? '' : 'Pilih tanggal yang jatuh pada hari Sabtu.');
        if (validMulai(tanggal)) {
            pilihan = tanggal;
            bulan = tanggalUtc(pilihan.getUTCFullYear(), pilihan.getUTCMonth(), 1);
        }
        tampilkanKalender();
    });
    kelompokAwal.addEventListener('change', tampilkanKalender);
    shift.addEventListener('change', tampilkanDetail);
    get('prev').addEventListener('click', () => pindahBulan(-1));
    get('next').addEventListener('click', () => pindahBulan(1));
    get('anggota').addEventListener('change', () => {
        jumlahKelompok();
        tampilkanDetail();
    });
    pencarian.addEventListener('input', () => {
        const kata = pencarian.value.trim().toLowerCase();
        for (const baris of pekerja) {
            baris.hidden = !baris.querySelector('.rotasi-identitas').textContent.toLowerCase().includes(kata);
        }
        get('kosong').hidden = !pekerja.length || pekerja.some(baris => !baris.hidden);
    });

    get('navigasi').hidden = false;
    get('filter').hidden = pekerja.length === 0;
    detail.hidden = false;
    jumlahKelompok();
    tampilkanKalender();
})();
