// Lapisan kecil terpisah agar langkah kaki tidak memerlukan penggambaran ulang seluruh kota.
window.aktivitasKantor = function (scene, reduced) {
    'use strict';
    const person = scene.querySelector('.orang-kantor').getContext('2d');
    const bike = scene.querySelector('.motor-kantor').getContext('2d');
    const action = scene.dataset.aktivitas;
    const holiday = scene.dataset.libur === '1';
    const leaving = action === 'pulang';
    const waiting = action === 'datang';
    const duration = waiting ? 2750 : 4500;
    const intro = document.getElementById('ep-splash') ? 1500 : 0;
    const day = Math.floor((Number(scene.dataset.waktu) + 28800) / 86400);
    let project, fence, daylight, allowed = false, moving = false;
    let elapsed = -intro, last = null, frame = null;

    function segment(c, color, size, a, b) {
        c.strokeStyle = color;
        c.lineWidth = size;
        c.beginPath();
        c.moveTo(...a);
        c.lineTo(...b);
        c.stroke();
    }
    function oval(c, fill, x, y, rx, ry) {
        c.fillStyle = fill;
        c.beginPath();
        c.ellipse(x, y, rx, ry, 0, 0, Math.PI * 2);
        c.fill();
    }

    function motorcycle(P, unit, width, sin, cos, lit) {
        if (!bike || holiday) return;
        const lane = -196;
        const [cx, cy] = P(0, lane, 0);
        const position = x => {
            const y = cy - (x - cx) * .24 * sin / cos;
            return 'translate3d(' + (x - 64) * unit + 'px,' + (y - 274 + 16) * unit + 'px,0)';
        };
        const style = bike.canvas.style;
        style.width = 96 * unit + 'px';
        style.height = 60 * unit + 'px';
        style.setProperty('--kanan', position(width * .71 + 64));
        style.setProperty('--kiri', position(-32));
        const c = bike;
        c.setTransform(2,0,0,2,0,0);
        c.clearRect(0,0,96,60);
        c.translate(64,44);
        c.lineCap = 'round';
        const p = (x,z,y = 0) => [x*cos - y*sin, -.24*(x*sin + y*cos) - .97*z];
        const line = (col, size, a,b) => segment(c,col,size,p(...a),p(...b));
        const dark = '#182735', body = lit ? '#b65241' : '#f16d40';
        line('#0b1e3866',4,[-12,0],[13,0]);
        if (lit) {
            const beam = c.createLinearGradient(...p(-10,8),...p(-52,0));
            beam.addColorStop(0,'#ffe59dbb');
            beam.addColorStop(1,'#ffefb000');
            line(beam,6,[-10,8],[-52,0]);
        }
        for (const x of [-11,11]) {
            for (const [r,col] of [[4.8,dark],[3,'#a8b9bd'],[1.6,'#34485a']]) {
                oval(c,col,...p(x,4.6),r*cos,r);
            }
        }
        line('#c5d3d0',1.7,[-11,5],[-7,16]);
        line(dark,2.4,[11,5],[-5,5]);
        line(body,5,[12,10],[4,7]);
        line(body,4,[-7,6],[-10,13]);
        line(dark,2.6,[2,11],[12,12]);
        line(dark,2.9,[4,12],[-2,10]);
        line(dark,2.6,[-2,10],[-3,5]);
        line('#10564e',6,[4,14],[2,21]);
        line('#55cda2',3,[2,21],[-2,16]);
        line('#257562',2.5,[-2,16],[-8,16]);
        line(dark,1.6,[-8,16],[-10,15]);
        oval(c,'#ffc550',...p(1,27),5,5);
        oval(c,dark,...p(-1,26),4.3,2.8);
        line('#c3f5f0',1,[-4,27],[-1,27]);
        oval(c,'#fffac5',...p(-12,13),1.8,1.8);
        oval(c,'#ff554a',...p(15,11),1.4,1.1);
    }

    // Pintu geser berada pada bidang yang sama dengan kaca di fasad.
    function door(open) {
        const c = person;
        function panel(col, a,b) {
            c.beginPath();
            for (const [x,z] of [[a,2],[a,31],[b,31],[b,2]]) c.lineTo(...project(x,-20,z));
            c.closePath();
            c.fillStyle = col;
            c.fill();
        }
        const light = c.createLinearGradient(...project(0,-20,31),...project(0,-20,2));
        light.addColorStop(0,daylight ? '#bcdad8' : '#ffe9a6');
        light.addColorStop(.68,daylight ? '#f8edcf' : '#edb965');
        light.addColorStop(.69,'#9e7759');
        light.addColorStop(1,'#e6cc9c');
        panel(light,-18,5);
        const gap = 9 * open;
        panel('#183a4d',-18,-6.5-gap);
        panel('#183a4d',-6.5+gap,5);
        for (const x of [-7.5-gap,-5.5+gap]) {
            segment(c,'#fff9df',1,project(x,-20,12),project(x,-20,19));
        }
    }

    // Gunakan siluet pagar asli untuk menutupi bagian kaki atau pintu di belakangnya.
    function fenceMask(bars) {
        const path = new Path2D();
        for (const [x,z,w,d,h] of bars) {
            const a = x + w, b = -56 + d, top = z + h;
            path.moveTo(...project(x,-56,z));
            for (const vertex of [[a,-56,z],[a,-56,top],[a,b,top],[x,b,top],[x,-56,top]]) {
                path.lineTo(...project(...vertex));
            }
            path.closePath();
        }
        return path;
    }

    const clamp = n => Math.max(0,Math.min(1,n));
    const ease = n => { const t = clamp(n); return t*t*(3-2*t); };

    function walk(ms) {
        const c = person;
        c.setTransform(2,0,0,2,0,0);
        c.clearRect(0,0,224,88);
        if (ms < 0 || !allowed || (ms >= duration && !waiting)) return;
        // Jalur yang sama ditempuh terbalik saat pulang.
        const t = leaving ? duration - ms : ms;
        const along = waiting ? clamp(t / 2500) : clamp(t / 1920);
        const toward = waiting ? 0 : clamp((t-1920) / 2020);
        const x = -82 + along * (waiting ? 68 : 75);
        const y = -78 + 58 * toward;
        const [px,py] = project(x,y,2);
        if (t > 2800) door(ease((t-2800)/580) * (1-ease((t-3990)/510)));
        const fade = ease(t/235) * (1-ease((t-3690)/280));
        if (fade > 0) drawPerson(ms,t,px,py,fade);
        if (y > -56 && fence) {
            c.save();
            c.globalCompositeOperation = 'destination-out';
            c.fill(fence);
            c.lineWidth = .35;
            c.stroke(fence);
            c.restore();
        }
    }

    function drawPerson(ms,t,px,py,fade) {
        const c = person;
        const cTurn = waiting ? 0 : ease((t-1760)/320);
        const step = Math.sin(ms * Math.PI / 360) * (waiting ? 1-ease((ms-2200)/300) : 1);
        const dir = leaving ? -1 : 1;
        const stride = step * (4.8 - 3*cTurn) * dir;
        const bob = .85 * Math.abs(step);
        const ink = '#142738', shirt = '#fff9e6', green = '#07816a', skin = '#f8b47a';
        c.save();
        c.globalAlpha = fade;
        c.translate(px,py);
        c.lineCap = 'round';
        oval(c,'#082e3d55',0,0,8,2);
        // Jari kaki terangkat saat kaki diayun. Tangan bergerak berlawanan.
        for (const side of [-1,1]) {
            const foot = side * (1.7+stride);
            const lift = 2 * Math.max(0,side*Math.cos(ms*Math.PI/360)) * Math.abs(step);
            const knee = [side*1.6 + stride*side*.4 + lift*dir,-5-bob];
            segment(c,ink,3,[side*1.4,-10-bob],knee);
            segment(c,ink,2.5,knee,[foot,-1-lift]);
            segment(c,'#0a1a27',2,[foot,-1-lift],[foot+dir*1.6,-1-lift]);
        }
        c.translate(0,-bob);
        segment(c,green,8,[0,-17],[0,-11]);
        segment(c,shirt,2.5,[-2,-19],[2,-19]);
        for (const side of [-1,1]) {
            const hand = [side*5-side*stride*.6, -10-Math.abs(step)];
            segment(c,shirt,2.8,[side*3,-17],hand);
            oval(c,skin,...hand,1.45,1.55);
            if (side === -dir) {
                c.fillStyle='#a15c30';
                c.fillRect(hand[0]-2.8,hand[1]+1,5.6,4.8);
                segment(c,'#673a24',1,[hand[0]-2.5,hand[1]+2],[hand[0]+2.5,hand[1]+2]);
            }
        }
        oval(c,ink,0,-24,5.6,5.8);
        if (leaving || cTurn < .85) {
            const face = dir*(1-cTurn)*2;
            oval(c,skin,face,-22.5,4.35,4.2);
            oval(c,ink,-dir,-26,4.95,3.2);
            oval(c,ink,face+dir*2,-23,.7,.9);
            if (leaving && cTurn>.65) oval(c,ink,face-dir*2,-23,.7,.9);
            segment(c,'#f7d46d',1,[0,-17],[0,-14]);
        } else {
            segment(c,'#e4bd68',1,[-3,-16],[3,-12]);
        }
        c.restore();
    }

    function tick(time) {
        frame = null;
        if (!moving || !project) return;
        if (last === null || time-last >= 32) {
            if (last !== null) elapsed += Math.min(time-last,100);
            last = time;
            walk(elapsed);
        }
        if (elapsed < duration) frame = requestAnimationFrame(tick);
    }
    function sync() {
        moving = allowed && !scene.classList.contains('jeda') && !document.hidden &&
            !reduced.matches && !document.documentElement.classList.contains('kurangi-gerak');
        if (!moving) {
            cancelAnimationFrame(frame);
            frame = last = null;
        } else if (project && elapsed < duration && frame === null) {
            frame = requestAnimationFrame(tick);
        }
    }
    reduced.addEventListener?.('change',sync);
    new MutationObserver(sync).observe(document.documentElement,{attributes:true,attributeFilter:['class']});

    return {
        pause: sync,
        update(wita) {
            const hm = wita.toISOString().slice(11,16);
            const today = !holiday && day === Math.floor(wita.getTime()/86400000);
            const working = today && hm >= scene.dataset.awal && hm <= scene.dataset.pulang;
            scene.classList.toggle('operasional',working);
            allowed = !!person && today && (action === 'masuk' || leaving ||
                (waiting && working && hm <= scene.dataset.akhir));
            if (!allowed && person) person.clearRect(0,0,448,176);
            sync();
        },
        draw(P,unit,width,sin,cos,lit,bars) {
            if (person) {
                const style = person.canvas.style;
                style.width = 224*unit+'px';
                style.height = 88*unit+'px';
                style.left = (width*.285-112)*unit+'px';
                style.bottom = (274-204-38)*unit+'px';
                project = (x,y,z) => [112+x*cos-y*sin,50-(x*sin+y*cos)*.24-z*.97];
                daylight = !lit;
                fence = !waiting && allowed ? fenceMask(bars) : null;
                walk(elapsed);
                sync();
            }
            motorcycle(P,unit,width,sin,cos,lit);
        }
    };
};
