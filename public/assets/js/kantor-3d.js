(() => {
    'use strict';
    const visual = document.querySelector('.kantor-visual');
    if (!visual) return;
    const header = visual.closest('header');
    const panel = header.querySelector('.kantor-panel');
    const canvas = visual.querySelector('canvas');
    const g = canvas.getContext('2d');
    if (!g) return;

    const skies = [['#58b9bb','#ffe7a3'], ['#309bd2','#bfeee7'], ['#ad6175','#ffb657'], ['#102347','#45558b']];
    const periods = ['pagi','siang','sore','malam'];
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    let phase = -1, angle = .35, drag = null, visible = true;

    function motion() {
        const night = phase === 3;
        visual.querySelector('.kantor-awan').hidden = night;
        visual.classList.toggle('kantor-bergerak', !reduced.matches && !night && visible && !document.hidden);
    }
    reduced.addEventListener?.('change', motion);

    // Waktu awal dari Laravel. Jam di sini hanya untuk tampilan.
    const offset = Number(visual.dataset.waktu) * 1000 - Date.now();
    let timer;
    function update() {
        clearTimeout(timer);
        if (document.hidden) return;
        const wita = new Date(Date.now() + offset + 8 * 3600000);
        const hour = wita.getUTCHours();
        const next = hour < 5 || hour >= 19 ? 3 : hour < 11 ? 0 : hour < 15 ? 1 : 2;
        panel.querySelector('time span').textContent = wita.toISOString().slice(11, 16);
        if (phase !== next) {
            phase = next;
            header.style.setProperty('--langit', skies[phase][0]);
            header.style.setProperty('--ufuk', skies[phase][1]);
            header.querySelector('.sapaan').textContent = 'Selamat ' + periods[phase] + ',';
            draw();
            motion();
        }
        timer = setTimeout(update, 60050 - wita.getUTCSeconds() * 1000 - wita.getUTCMilliseconds());
    }

    // Proyeksi ortografis. Gambar ulang hanya saat sudut atau suasana berubah.
    function oval(x,y,w,h,color){g.fillStyle=color;g.beginPath();g.ellipse(x,y,w,h,0,0,Math.PI*2);g.fill()}
    function draw(){
     g.setTransform(2,0,0,2,0,0);g.clearRect(0,0,300,240)
     const night=phase===3,s=Math.sin(angle),k=Math.cos(angle)
     const sunY=[55,45,77,45][phase]
     for(let r of [43,32,21])oval(240,sunY,r,r,r===21?(night?'#f5f4ff':'#fff6c5'):'#fff2c325')
     if(night){for(let i=0;i<26;i++)oval(34+i*61%259,15+i*41%88,1,1,'#fff9')}
     const P=(x,y,z)=>[151+x*k-y*s,198-(x*s+y*k)*.24-z*.97]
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
        oval(150,205,110,22,'#002e353a');
        box(-90,-66,-9,180,132,9,...green);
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
                const lit=night && (j+Math.floor(z/10))%4!==0;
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
        tree(-76,-30,12);
        // Pagar geser terbuka di tengah.
        for(const [x,w] of [[-61,37],[10,42]]){
            for(let j=0;j<=w;j+=3) box(x+j,-56,3,.85,1,16,...red);
            for(const z of [3,19]) box(x,-56,z,w,1.6,1.3,...red);
            for(const a of [x,x+w-1]) box(a,-56,2,1.4,1.6,18,...red);
        }
     if(night||phase===2){g.globalCompositeOperation='source-atop';g.fillStyle=night?'#14245242':'#ff822720';g.fillRect(0,0,300,240);g.globalCompositeOperation='source-over'}
    }

    function rotate(delta) {
        angle = Math.max(0, Math.min(.92, angle + delta));
        draw();
    }
    canvas.addEventListener('pointerdown', event => {
        if (!event.isPrimary || event.button !== 0) return;
        canvas.setPointerCapture(event.pointerId);
        drag = event.clientX;
    });
    canvas.addEventListener('pointermove', event => {
        if (drag === null || !event.isPrimary) return;
        rotate((event.clientX - drag) * .009);
        drag = event.clientX;
    });
    canvas.addEventListener('lostpointercapture', () => { drag = null; });
    document.addEventListener('visibilitychange', () => { update(); motion(); });
    window.addEventListener('pageshow', update);
    update();
    header.classList.add('kantor-aktif');
    visual.hidden = panel.hidden = false;
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(([entry]) => {
            visible = entry.isIntersecting;
            motion();
        }).observe(visual);
    }
})();
