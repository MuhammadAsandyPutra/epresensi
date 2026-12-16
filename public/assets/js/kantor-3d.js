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
    const pause = panel.querySelector('[data-awan]');
    let phase = -1, angle = .53, drag = null, visible = true, paused = false;
    try { paused = localStorage.getItem('bprs.awan') === 'jeda'; } catch {}

    function motion() {
        const night = phase === 3;
        visual.querySelector('.kantor-awan').hidden = night;
        pause.hidden = reduced.matches || night;
        pause.textContent = paused ? '▶' : 'Ⅱ';
        pause.title = paused ? 'Gerakkan awan' : 'Jeda awan';
        pause.setAttribute('aria-label', pause.title);
        visual.classList.toggle('kantor-bergerak', !pause.hidden && !paused && visible && !document.hidden);
    }
    pause.addEventListener('click', () => {
        paused = !paused;
        try { localStorage.setItem('bprs.awan', paused ? 'jeda' : 'jalan'); } catch {}
        motion();
    });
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
     const night=phase===3,s=Math.sin(angle),k=Math.cos(angle),light=night?'#ffe299':'#a5ebe7'
     const sunY=[54,32,77,43][phase]
     for(let r of [43,32,21])oval(225,sunY,r,r,r===21?(night?'#f5f4ff':'#fff6c5'):'#fff2c325')
     if(night){for(let i=0;i<26;i++)oval(34+i*61%259,15+i*41%88,1,1,'#fff9')}
     const P=(x,y,z)=>[151+x*k-y*s,165-(x*s+y*k)*.39-z*.92]
     function face(points,col){g.fillStyle=col;g.beginPath();points.forEach(([x,y,z])=>g.lineTo(...P(x,y,z)));g.closePath();g.fill();g.strokeStyle=col;g.lineWidth=.42;g.stroke()}
     function box(x,y,z,w,d,h,top,front,side){
     const a=x+w,b=y+d,u=z+h
     face([[x,y,z],[a,y,z],[a,y,u],[x,y,u]],front)
     face([[x,y,z],[x,b,z],[x,b,u],[x,y,u]],side)
     face([[x,y,u],[a,y,u],[a,b,u],[x,b,u]],top)
     }
     const white=['#fff9e9','#e1ebe0','#92b7af'],green=['#449684','#146553','#0c453d'],gold=['#ffe499','#e6ad4e','#ad702f']
     oval(148,190,113,32,'#002e3540')
     box(-91,-62,-12,182,124,12,'#86c4a2','#38836c','#245d54')
     box(-86,-57,0,172,114,2,'#c0d8cb','#85afa0','#7ba599')
     function tree(x,y,r){
     box(x-2,y-2,2,4,4,21,'#916447','#855131','#58351f')
     let [a,b]=P(x,y,26)
     let grad=g.createRadialGradient(a+4,b-9,2,a,b,r*1.5);grad.addColorStop(0,'#a8d572');grad.addColorStop(.6,'#389266');grad.addColorStop(1,'#105746');oval(a,b,r,r*1.42,grad)
     }
     tree(73,34,15);tree(75,3,11)
     box(-54,-22,2,111,65,85,...white)
     for(let floor of [9,40,68]){
     box(-51,-23,floor,105,1,19,...green)
     for(let j=0;j<9;j++)box(-49+j*11.5,-24,floor+2,9.5,1,15,'#aee1dc',night&&j%3!==1?light:'#347779','#195657')
     for(let j=0;j<5;j++)box(-55,-19+j*12,floor+2,1,9,15,'#70aca8','#286565',night&&j%2?light:'#215659')
     box(-57,-26,floor+19,117,72,4,...white)
     }
     box(-58,-27,91,119,74,5,...green);box(-54,-23,96,111,66,2,...white)
     box(-28,7,98,47,24,7,...white)
     box(-45,-28,3,17,4,94,...green)
     for(let x of [-44,-39,-34])box(x,-29,4,2,1,92,...gold)
     box(-22,-28,60,66,4,27,...green)
     let [a,b]=P(-17,-29,67)
     g.save();g.transform(k,-s*.39,0,.92,a,b);g.fillStyle='#ffe8ac';g.font='bold 18px sans-serif';g.fillText('BPRS',0,0);g.restore()
     box(-19,-44,2,49,22,3,...white);box(-16,-40,5,43,18,3,...white)
     box(-8,-27,8,26,4,23,...green)
     for(let x of [-6,6])box(x,-28,8,10,1,20,'#9fcbc4',light,'#247e72')
     for(let x of [-16,22])box(x,-38,7,4,4,24,...white)
     box(-21,-42,30,52,20,5,...gold)
     for(let x of [-71,48]){box(x,-48,2,29,13,6,...white);box(x+1,-47,8,27,11,7,...green)}
     tree(-71,20,14);tree(-72,-16,12);tree(-65,-41,10)
     if(night||phase===2){g.globalCompositeOperation='source-atop';g.fillStyle=night?'#14245242':'#ff822720';g.fillRect(0,0,300,240);g.globalCompositeOperation='source-over'}
    }

    function rotate(delta) {
        angle = Math.max(.12, Math.min(1.12, angle + delta));
        draw();
    }
    panel.querySelector('[data-putar]').addEventListener('click', () => rotate(angle > .89 ? -.78 : .26));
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
