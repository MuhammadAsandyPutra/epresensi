(() => {
    'use strict';
    const visual = document.querySelector('.koridor-kantor');
    if (!visual) return;
    const header = visual.closest('header');
    const canvas = visual.querySelector('canvas');
    const car = visual.querySelector('.mobil-kantor')?.getContext?.('2d');
    const button = visual.querySelector('.putar-kantor');
    const g = canvas.getContext('2d');
    // Saat langsung masuk dashboard, tunggu pembuka agar lintasan pertama terlihat.
    if (car && document.getElementById('ep-splash')) car.canvas.style.animationDelay = '1.4s';
    const compact = window.matchMedia('(prefers-reduced-motion: reduce)');
    const holiday = visual.dataset.libur === '1';
    const activity = window.aktivitasKantor?.(visual, compact);
    const periods = ['pagi', 'siang', 'sore', 'malam'];
    let phase = -1, angle = .5, drag = null, frame = null;
    let visible = !('IntersectionObserver' in window), lights = false, timer;

    // WITA sudah digeser ke UTC oleh update(). Jangan gunakan zona waktu perangkat lagi.
    const ucapan = {
        natal: 'Selamat Natal', merdeka: 'Dirgahayu Indonesia', tahunbaru: 'Selamat Tahun Baru',
        milad: 'Selamat Milad BPRS', ultah: 'Selamat ulang tahun', ramadan: 'Marhaban ya Ramadan', fitri: 'Selamat Idulfitri',
    };
    let tanggalTema = '', tema = '', dekorasi = null, modul = null;
    function hijriah(hari) {
        const {ramadan, idulfitri} = visual.dataset;
        const t = Date.parse(hari);
        const awal = Date.parse(ramadan), akhir = Date.parse(idulfitri);
        const satuHari = 86400000;
        // Koreksi lokal juga menonaktifkan selisih tanggal di tepi periode otomatis.
        if (t >= awal - 7*satuHari && t <= akhir + 7*satuHari) {
            if (t >= awal && t < akhir) return 'ramadan';
            return t >= akhir && t < akhir + 2*satuHari ? 'fitri' : '';
        }
        try {
            const fmt = new Intl.DateTimeFormat('en-US-u-ca-islamic-umalqura', {
                timeZone: 'UTC', month: 'numeric', day: 'numeric',
            });
            if (!fmt.resolvedOptions().calendar.startsWith('islamic')) return '';
            const parts = fmt.formatToParts(t);
            const month = +parts.find(p => p.type === 'month').value;
            const day = +parts.find(p => p.type === 'day').value;
            return month === 9 ? 'ramadan' : month === 10 && day <= 2 ? 'fitri' : '';
        } catch { return ''; }
    }

    function kalender(hari) {
        tanggalTema = hari;
        const tanggal = hari.slice(8,10) + '-' + hari.slice(5,7);
        const tetap = {'25-12':'natal', '17-08':'merdeka', '01-01':'tahunbaru'}[tanggal];
        const ulang = tanggal === visual.dataset.ultah;
        const milad = tanggal === visual.dataset.milad;
        const bulan = tetap ? '' : hijriah(hari);
        tema = tetap || (bulan === 'fitri' ? bulan : milad ? 'milad' : ulang ? 'ultah' : bulan);
        const salam = header.querySelector('.sapaan');
        salam.textContent = (ulang ? ucapan.ultah : ucapan[tema] || 'Selamat ' + periods[phase]) + ',';
        if (header.dataset.tema === tema && (!tema || dekorasi || modul)) return;
        header.dataset.tema = tema;
        visual.querySelector('.hiasan-kantor')?.remove();
        dekorasi = null;
        if (!tema) return;
        // Unduh gambar vektor hanya saat beranda tampak pada hari spesial.
        const pilihan = tema;
        modul ??= import(visual.dataset.dekorasi);
        modul.then(({pasang}) => {
            if (pilihan !== tema || dekorasi) return;
            dekorasi = pasang(visual, pilihan);
            if (g) resize();
        }).catch(() => { modul = null; }); // Gedung dan presensi tetap berfungsi bila aset gagal dimuat.
    }

    // Titik awal dari server. Jam ini hanya untuk tampilan, bukan waktu pencatatan presensi.
    const offset = Number(visual.dataset.waktu) * 1000 - Date.now();
    function update(force = false) {
        clearTimeout(timer);
        visual.classList.toggle('jeda', !visible || document.hidden);
        if (!visible || document.hidden) {
            cancelAnimationFrame(frame);
            activity?.pause();
            return;
        }
        const wita = new Date(Date.now() + offset + 8 * 3600000);
        activity?.update(wita);
        const hour = wita.getUTCHours();
        const next = hour < 5 || hour >= 19 ? 3 : hour < 11 ? 0 : hour < 15 ? 1 : 2;
        header.querySelector('time span').textContent = wita.toISOString().slice(11, 16);
        const lit = hour < 5 || hour > 17 || (hour === 17 && wita.getUTCMinutes() >= 30);
        if (phase !== next || lights !== lit) {
            lights = lit;
            phase = next;
            header.dataset.time = String(phase);
            tanggalTema = '';
            force = true;
        }
        const hari = wita.toISOString().slice(0, 10);
        if (tanggalTema !== hari) {
            kalender(hari);
            force = true;
        }
        if (force && g && visible) resize();
        timer = setTimeout(update, 60050 - wita.getUTCSeconds() * 1000 - wita.getUTCMilliseconds());
    }
    function resume() {
        update(true);
    }
    document.addEventListener('visibilitychange', resume);
    window.addEventListener('pageshow', resume);
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(([entry]) => {
            visible = entry.isIntersecting;
            resume();
        }).observe(visual);
    }
    update();
    if (!g) { canvas.hidden = true; return; }
    button.hidden = false;
    if ('ResizeObserver' in window) new ResizeObserver(resize).observe(visual);
    else window.addEventListener('resize', resize);

    function oval(x,y,w,h,color){g.fillStyle=color;g.beginPath();g.ellipse(x,y,w,h,0,0,Math.PI*2);g.fill()}
    // Kanvas memakai koordinat prototipe 440 × 274. Layar lebar memperluas koridor,
    // sedangkan nama panjang menambah ruang langit tanpa meregangkan fasad.
    function resize() {
        if (!visible || document.hidden) return;
        const ratio = Math.min(2, window.devicePixelRatio || 1);
        const w = Math.round(visual.clientWidth * ratio);
        const h = Math.round(visual.clientHeight * ratio);
        if (!w || !h) return;
        if (w !== canvas.width) canvas.width = w;
        if (h !== canvas.height) canvas.height = h;
        draw();
    }

    function poly(points, color) {
        g.beginPath();
        for (const point of points) g.lineTo(...point);
        g.closePath();
        g.fillStyle = color;
        g.fill();
    }

    function line(x, y, a, b, color, width = 1) {
        g.beginPath();
        g.moveTo(x, y);
        g.lineTo(a, b);
        g.strokeStyle = color;
        g.lineWidth = width;
        g.stroke();
    }

    function glow(x, y, r, tint) {
        const grad = g.createRadialGradient(x, y, 0, x, y, r);
        grad.addColorStop(0, tint);
        grad.addColorStop(1, '#ffe6a300');
        oval(x, y, r, r, grad);
    }

    function lamp(x, y, h) {
        const top = y - h;
        oval(x, y, 5, 1.5, '#14383e88');
        line(x, y, x, top, '#374953', 2.4);
        line(x, y, x, y - 10, '#273f48', 4.5);
        line(x, top, x - 10, top - 3, '#374953', 2.2);
        oval(x - 12, top - 3, 6, 2.5, '#354c4c');
        oval(x - 12, top - 1, 5, 1.6, lights ? '#ffe4a0' : '#f5f1cc');
        if (lights) {
            glow(x - 12, top, 21, '#ffca6599');
            glow(x - 12, top, 9, '#ffde8fbb');
        }
    }

    function city(width, height) {
        const evening = phase >= 2;
        if (phase === 3) {
            for (let i = 0; i < 48; i++) {
                oval(i * 73 % width, i * 43 % (height - 185) - height + 274, .8, .8, '#fffae2ad');
            }
        }
        // Siluet gedung jauh dan deretan ruko.
        for (let i = 0; i * 23 < width + 10; i++) {
            const x = i * 23 - 8, h = 30 + (i * 47 % 60);
            g.fillStyle = evening ? '#534e6e77' : '#59889866';
            g.fillRect(x, 176 - h, 22, h);
            if (i % 3 === 0) g.fillRect(x + 4, 170 - h, 12, 6);
            for (let k = 0; k < h - 10; k += 9) {
                for (let j = 0; j < 3; j++) {
                    g.fillStyle = lights && (j + k + i) % 4 === 1 ? '#ffe0a3bb' : '#4e4c6b35';
                    g.fillRect(x + 3 + 6 * j, 180 - h + k, 3, 4);
                }
            }
        }
        for (let i = 0; i * 63 < width + 15; i++) {
            const x = i * 63 - 15, y = 131 + i % 3 * 11;
            g.fillStyle = evening ? '#394b60' : '#8dadaf';
            g.fillRect(x, y, 61, 60);
            g.fillStyle = evening ? '#617582' : '#ccded2';
            g.fillRect(x, y, 61, 3);
            for (let j = 0; j < 5; j++) {
                g.fillStyle = lights && (i + j) % 3 === 0 ? '#fbd09a' : '#284358';
                g.fillRect(x + 5 + 11 * j, y + 7, 7, 10);
            }
            g.fillStyle = evening ? '#28394b' : '#487077';
            g.fillRect(x + 2, y + 21, 58, 5);
        }
        for (let i = 0; i * 16 < width + 16; i++) {
            const r = 11 + (i * 7 % 15), x = i * 16;
            oval(x, 172, r, r, evening ? '#263e48' : '#4d9c69');
            oval(x + 3, 175, r, r * .77, evening ? '#203943' : '#277459');
        }
        g.fillStyle = evening ? '#304949' : '#69a555';
        g.fillRect(0, 176, width, 100);
    }

    function street(P, width, ox) {
        // Bidang tanah memakai proyeksi yang sama dengan pagar, teras, dan gedung.
        function plane(x1, y1, x2, y2, col) {
            poly([P(x1, y1, 0), P(x2, y1, 0), P(x2, y2, 0), P(x1, y2, 0)], col);
        }
        const evening = phase >= 2;
        const edge = Math.ceil(width);
        g.save();
        g.beginPath();
        g.rect(0, 169, width, 106);
        g.clip();
        plane(-edge, 0, edge, -edge, evening ? '#395350' : '#83b956');
        plane(-edge, -70, edge, -92, evening ? '#a79d91' : '#d7d5be');
        plane(-edge, -92, edge, -101, evening ? '#737984' : '#a2a592');
        plane(-edge, -101, edge, -edge, evening ? '#354459' : '#607178');
        plane(-edge, -104, edge, -107, '#fbefbd');
        plane(-edge, -235, edge, -238, '#ecdfae');
        plane(-edge, -239, edge, -edge, evening ? '#243743' : '#397b4e');
        for (let x = -edge; x < edge; x += 54) {
            plane(x, -168, x + 27, -173, '#ecede0');
            plane(x, -92, x + 25, -100, evening ? '#586376' : '#83908d');
        }
        for (let x = -56; x <= 6; x += 11) plane(x, -114, x + 6, -152, '#d8d8cb');
        plane(-35, -47, 28, -101, evening ? '#b7aa99' : '#e6d7b9');
        for (let i = 0; i < 5; i++) plane(-35, -66 - i * 7, 28, -67 - i * 7, '#968b7780');
        poly([P(-86,-62,0), P(-164,-25,0), P(-133,61,0), P(74,65,0), P(90,-57,0)], '#073b3e42');
        g.restore();
        for (const side of [-1, 1]) {
            for (let i = 0; i < 18; i++) {
                const [x, y] = P(side * (99 + i * 9), -54, 0);
                if (y < 171 || x < -10 || x > width + 10) continue;
                const r = 6 + i % 4;
                oval(x, y, 10, 2, '#19433e');
                oval(x, y - 5, r + 2, r * .82, evening ? '#184446' : '#196849');
                oval(x + 1, y - 8, r, r * .69, evening ? '#346058' : '#62a644');
                oval(x + 2, y - 10, r * .65, r * .4, evening ? '#4e7866' : '#a4ce53');
            }
        }
        lamp(ox + 97, 187, 68);
        lamp(ox + 255, 185, 54);
        const [lx, ly] = P(-175, -83, 0);
        if (lx > 20 && lx < ox - 115) lamp(lx, ly, 67);
    }

    // Satu sprite kecil untuk jalur di sisi kantor. Pakai proyeksi jalan agar roda
    // tetap menyentuh aspal saat sudut pandang atau ukuran kartu berubah.
    function paintCar(P, width, scale, sin, cos) {
        if (!car) return;
        const sprite = car.canvas;
        const unit = scale * visual.clientHeight / canvas.height;
        const lane = -137;
        const [cx, cy] = P(0, lane, 0);
        const position = x => {
            const y = cy - (x - cx) * .24 * sin / cos;
            return 'translate3d(' + (x - 55) * unit + 'px,' + (y - 274 + 24) * unit + 'px,0)';
        };
        // Pada sudut lebar, akhiri perjalanan sebelum aspal terpotong di cakrawala.
        const horizon = sin > 0 ? cx + (cy - 166) * cos / (.24 * sin) : Infinity;
        const end = Math.min(width * .71 + 48, horizon);
        sprite.style.width = 148 * unit + 'px';
        sprite.style.height = 64 * unit + 'px';
        sprite.style.setProperty('--dari', position(-88));
        sprite.style.setProperty('--ke', position(end));
        visual.style.setProperty('--siklus', Math.max(10, (end + 88) / 42) + 's');

        car.setTransform(2, 0, 0, 2, 0, 0);
        car.clearRect(0, 0, 148, 64);
        car.translate(55 - cx, 40 - cy);
        const point = (x, y, z) => P(x, lane + y, z);
        function panel(color, ...points) {
            car.beginPath();
            for (const vertex of points) car.lineTo(...point(...vertex));
            car.closePath();
            car.fillStyle = car.strokeStyle = color;
            car.fill();
            car.lineWidth = .35;
            car.stroke();
        }
        function wheel(x, y) {
            car.save();
            car.translate(...point(x, y, 4.6));
            car.transform(cos, -.24 * sin, 0, .97, 0, 0);
            for (const [r, fill] of [[4.9, '#142332'], [3.1, '#a3b4bb'], [2.2, '#465c6a'], [1, '#d7e0dd']]) {
                car.beginPath();
                car.arc(0, 0, r, 0, Math.PI * 2);
                car.fillStyle = fill;
                car.fill();
            }
            car.restore();
        }

        const roof = lights ? '#c1cbd7' : '#fffef5';
        const paint = lights ? '#91a8bd' : '#e9efeb';
        const rear = lights ? '#657f96' : '#afc5c7';
        const glass = lights ? '#173046' : '#234456';
        const trim = '#142c38';
        if (lights) {
            const beam = car.createLinearGradient(...point(27, 0, 0), ...point(85, 0, 0));
            beam.addColorStop(0, '#fff2ab99');
            beam.addColorStop(1, '#fff2ab00');
            panel(beam, [26,-8,0],[85,-18,0],[85,18,0],[26,8,0]);
        }
        panel('#071c2f66', [-32,-9,0],[22,-13,0],[31,-6,0],[30,9,0],[-29,12,0]);
        wheel(-19, 9);
        wheel(19, 9);
        // Bodi, kap mesin, kaca dan lampu.
        panel(trim, [-29,-11,3],[29,-11,3],[29,-11,7],[-29,-11,7]);
        panel(rear, [-29,-11,4],[-29,11,4],[-29,11,13],[-29,-11,13]);
        panel(paint, [-29,-11,5],[29,-11,5],[30,-11,9],[26,-11,12],[12,-11,14],[-29,-11,13]);
        panel(roof, [12,-11,14],[26,-11,12],[26,11,12],[12,11,14]);
        panel(paint, [-29,-11,13],[-24,-9,22],[-19,-8,24],[2,-8,24],[14,-11,13]);
        panel(rear, [-29,-11,13],[-29,11,13],[-24,9,22],[-24,-9,22]);
        panel(roof, [-24,-9,22],[-24,9,22],[-19,8,24],[2,8,24],[2,-8,24],[-19,-8,24]);
        panel(glass, [2,-8,23],[2,8,23],[13,10,14],[13,-10,14]);
        panel(glass, [-28,-9,14],[-28,9,14],[-24,8,21],[-24,-8,21]);
        panel(glass, [-24,-10,14],[-21,-9,21],[-8,-9,22],[-8,-10,14]);
        panel(glass, [-6,-10,14],[-6,-9,22],[1,-9,22],[10,-10,14]);
        panel('#8ecdda55', [-20,-9,21],[-14,-9,21],[-19,-10,14],[-23,-10,14]);
        panel('#107663', [-27,-11,6],[27,-11,6],[27,-11,7],[-27,-11,8]);
        panel(trim, [8,-12,13],[12,-12,13],[11,-12,15],[8,-12,15]);
        panel(trim, [-29,-4,7],[-29,4,7],[-29,4,10],[-29,-4,10]);
        for (const side of [-1,1]) {
            panel(lights ? '#ff5142' : '#b53732', [-29,side*5,10],[-29,side*11,10],[-29,side*11,13],[-29,side*5,13]);
        }
        panel(lights ? '#fffbd1' : '#ffdc90', [24,-11,9],[30,-11,9],[26,-11,12],[23,-11,12]);
        wheel(-19, -11);
        wheel(19, -11);
    }

    function draw() {
        if (phase < 0 || document.hidden || !visible) return;
        const scale = Math.min(canvas.width / 440, canvas.height / 274);
        const width = canvas.width / scale, height = canvas.height / scale;
        const ox = width * .285;
        g.setTransform(scale, 0, 0, scale, 0, canvas.height - 274 * scale);
        g.clearRect(0, 274 - height, width, height);
        const night = lights, s = Math.sin(angle), k = Math.cos(angle);
        const P = (x, y, z) => [ox + x*k - y*s, 204 - (x*s + y*k)*.24 - z*.97];
        city(width, height);
        street(P, width, ox);
        if (!holiday) paintCar(P, width, scale, s, k);
     function face(points,col){g.fillStyle=col;g.beginPath();points.forEach(([x,y,z])=>g.lineTo(...P(x,y,z)));g.closePath();g.fill();g.strokeStyle=col;g.lineWidth=.42;g.stroke()}
     function box(x,y,z,w,d,h,top,front,side){
     const a=x+w,b=y+d,u=z+h
     face([[x,y,z],[a,y,z],[a,y,u],[x,y,u]],front)
     face([[x,y,z],[x,b,z],[x,b,u],[x,y,u]],side)
     face([[x,y,u],[a,y,u],[a,b,u],[x,b,u]],top)
     }
        const white=['#fffef4','#f3f5ed','#a5b7b8'];
        const green=['#52a78a','#14715b','#0a483f'];
        const red=['#ff9970','#dd4d32','#963724'];
        const wall=['#ffcf97',night?'#ba7661':phase===2?'#f48c46':'#ffa561','#be613f'];
        const glass=['#47647c','#233e56','#10253f'];
        const dark=['#45606a','#193439','#132929'];
        function text(str,x,y,z,size,width,color) {
            const [a,b]=P(x,y,z);
            g.save();
            g.transform(k,-s*.24,0,.97,a,b);
            g.fillStyle=color;
            g.font='900 '+size+'px Arial, sans-serif';
            g.fillText(str,0,0,width);
            g.restore();
        }
        function tree(x,y,r) {
            box(x-1.8,y-1.8,2,3.6,3.6,27,'#a97852','#755039','#533a2f');
            for(const [dx,dy,z,m] of [[0,1,35,1],[-7,0,26,.78],[7,-2,28,.84],[0,-4,37,.74]]) {
                const [a,b]=P(x+dx,y+dy,z);
                const grad=g.createRadialGradient(a+3,b-6,1,a,b,r*m*1.4);
                grad.addColorStop(0,'#bdde74');
                grad.addColorStop(.65,'#469854');
                grad.addColorStop(1,'#095643');
                oval(a,b,r*m,r*m*1.15,grad);
            }
        }
        // Pelataran dan jalan masuk.
        box(-90,-66,-1,180,132,1,...green);
        box(-89,-65,0,178,130,2,'#e7d6b9','#ccb898','#968b77');
        for(let y=-60;y<-14;y+=10) box(-58,y,2,119,.42,.1,'#cabab0','#cabab0','#cabab0');
        for(const x of [-86,66]) box(x,-58,2,20,112,3,'#92ba69','#658d4f','#4d7450');
        tree(76,38,15);
        tree(76,-12,12);
        face([[-80,-39,2],[46,-39,2],[65,30,2],[-80,45,2]],'#b6ac9c');
        // Sayap kanan mundur dari muka utama.
        box(28,6,2,37,47,125,wall[0],night?"#975452":"#de8048",wall[2]);
        box(27,5,127,39,49,6,...white);
        box(52,5,83,9,1,33,...white);
        box(53,4,84,7,1,31,...glass);
        box(44,3,2,20,3,60,...wall);
        // Fasad tiga lantai, dua bidang kaca 6 x 2.
        box(-53,-14,2,87,67,151,...wall);
        box(-54,-15,153,89,69,2,...white);
        box(-51,-11,155,83,62,.4,'#b6bab5','#afa89c','#afa89c');
        for(const z of [65,114]) {
            box(-28,-14.7,z-1,53,1,29,'#ab633a','#bb7047','#aa5b38');
            box(-29,-15.5,z,53,1,28,...white);
            for(let j=0;j<6;j++) for(let row=0;row<2;row++){
                const lit=night && !holiday && (j+Math.floor(z/10))%4!==0;
                const pane=lit?(row?'#ffdf88':'#ffeabc'):glass[(row+j%2)%2+1];
                const x=-28+j*8.65,h=z+1+row*13.5;
                face([[x,-15.6,h],[x+7.6,-15.6,h],[x+7.6,-15.6,h+12.4],[x,-15.6,h+12.4]],pane);
            }
            box(-30,-17,z-1,55,3,1,...white);
        }
        // Bingkai hijau dan papan nama.
        for(const x of [-54,-39]) box(x,-20,46,3.5,6,106,...green);
        for(const z of [134,149]) box(-54,-20,z,18.5,6,3.5,...green);
        box(-50,-19,138,10,4,10,...white);
        box(-49.5,-20,139,9,1,8,'#263663','#202855','#18254d');
        text('iB',-49,-20.3,139.8,6,8,'white');
        oval(...P(-42,-20.5,145.5),1.5,1.5,'#ff8354');
        box(-54,-19,152,89,5,12,...white);
        face([[-50,-19.3,154],[-44,-19.3,162],[-39,-19.3,154]],'#10795e');
        face([[-46,-19.5,156],[-44,-19.5,159],[-43,-19.5,156]],'#fffdf2');
        text('BANK PEMBIAYAAN RAKYAT SYARIAH',-35,-19.3,159.5,3.8,68,'#236549');
        text('BARKAH GEMADANA',-35,-19.3,153.7,6.6,68,'#134674');
        // Pintu kaca, portal merah bata dan kanopi berusuk.
        box(-53,-16,2,87,2,45,...dark);
        for(let x=-49;x<33;x+=10) box(x,-17,2,.9,1,43,...white);
        box(-50,-17,32,82,1,1,...white);
        box(-21,-18,2,29,2,32,...red);
        box(-18,-19,2,23,1,29,...glass);
        for(const x of [-8,-6]) box(x,-20,11,.8,1,7,...white);
        for(const x of [-54,33]) box(x,-34,2,2,2,43,...dark);
        box(-57,-36,45,95,23,3,...green);
        for(let x=-56;x<38;x+=4) box(x,-36,48,.8,22,.6,...dark);
        box(-24,-27,2,36,8,1.5,...white);
        tree(-75,23,14);
        if (tema !== 'natal' || !dekorasi) tree(-76,-30,12);
        dekorasi?.(g, P, night);
        // Pada hari tanpa jadwal, kedua daun pagar bertemu di tengah.
        const gates = holiday ? [[-44,37],[-7,42]] : [[-61,37],[10,42]];
        const bars = [];
        function bar(x,z,w,d,h) {
            bars.push([x,z,w,d,h]);
            box(x,-56,z,w,d,h,...red);
        }
        for (const [x,w] of gates) {
            for (let j=0; j<=w; j+=3) bar(x+j,3,.85,1,16);
            for (const z of [3,19]) bar(x,z,w,1.6,1.3);
            for (const a of [x,x+w-1]) bar(a,2,1.4,1.6,18);
        }
        activity?.draw(P, scale * visual.clientHeight / canvas.height, width, s, k, lights, bars);
        if (phase >= 2 || lights) {
            g.globalCompositeOperation = 'source-atop';
            g.fillStyle = phase === 3 ? '#08163347' : lights ? '#24316327' : '#ff82271c';
            g.fillRect(0, 0, width, 274);
            g.globalCompositeOperation = 'source-over';
        }
        if (lights) {
            glow(...P(-9,-26,38),26,'#ffe89688');
            glow(...P(-9,-54,0),39,'#ffd78455');
        }
    }

    const clamp = value => Math.max(0,Math.min(.68,value));
    function turn(goal) {
        cancelAnimationFrame(frame);
        goal = clamp(goal);
        const from = angle, start = performance.now();
        function step(now) {
            const stop = compact.matches || document.documentElement.classList.contains('kurangi-gerak');
            const u = stop ? 1 : Math.min(1,Math.max(0,(now-start)/470));
            angle = from + (goal-from)*(1-(1-u)**3);
            draw();
            if (u < 1) frame = requestAnimationFrame(step);
        }
        step(start);
    }
    const switchView = () => turn(angle > .45 ? .14 : .66);
    // Klik asli mencakup keyboard dan pembaca layar. Sesudah digeser, lewati klik lanjutan.
    let dragged = false;
    button.addEventListener('pointerdown', event => {
        if (!event.isPrimary || event.button !== 0) return;
        cancelAnimationFrame(frame);
        button.focus({preventScroll:true});
        button.setPointerCapture(event.pointerId);
        dragged = false;
        drag = {id:event.pointerId,x:event.clientX,angle};
    });
    button.addEventListener('pointermove',event => {
        if (event.pointerId !== drag?.id) return;
        const dx = event.clientX - drag.x;
        if (Math.abs(dx) > 4) dragged = true;
        if (dragged) {
            angle = clamp(drag.angle + dx*.009);
            draw();
        }
    });
    button.addEventListener('pointerup',event => {
        if (event.pointerId !== drag?.id) return;
        drag = null;
    });
    button.addEventListener('lostpointercapture',event => {
        if (drag?.id === event.pointerId) drag = null;
    });
    button.addEventListener('click', event => {
        if (!dragged || event.detail === 0) switchView();
        dragged = false;
    });
    button.addEventListener('keydown',event => {
        if (!['ArrowLeft','ArrowRight','Home','End'].includes(event.key)) return;
        event.preventDefault();
        if (event.key==='ArrowLeft') turn(angle-.2);
        else if (event.key==='ArrowRight') turn(angle+.2);
        else if (event.key==='Home') turn(0);
        else if (event.key==='End') turn(.68);
    });
})();
