// Ornamen vektor lokal. Semua bentuk dan warna di sini konstan, tanpa input profil.
const emas = '#ffd06c', putih = '#fff5cc', merah = '#ed3443', hijau = '#0c7653';
const pesta = ['#16c6aa', '#ffbe50', '#f57795', '#8c70e3'];
const ulang = (n, gambar) => Array.from({length:n}, (_, i) => gambar(i)).join('');
const bintang = (x,y,r) => `<path fill="${putih}" transform="translate(${x} ${y}) scale(${r})"
    d="M0 -1Q.08 -.08 1 0Q.08 .08 0 1Q-.08 .08 -1 0Q-.08 -.08 0 -1"/>`;
const svg = (w,h,isi) => `<svg viewBox="0 0 ${w} ${h}" xmlns="http://www.w3.org/2000/svg">${isi}</svg>`;

function gantung(x,y,isi,ukuran=1) {
    return `<g transform="translate(${x} 0)"><g class="ayun" style="animation-delay:-${x%5}s">
        <path d="M0 -4V${y}" stroke="#b27d34" stroke-width=".9"/>
        <g transform="translate(0 ${y}) scale(${ukuran})">${isi}</g></g></g>`;
}

function lentera() {
    return `<path fill="#134651" stroke="${emas}" stroke-width="1.5"
        d="M0 0Q1 5 9 9L7 25L0 31L-7 25L-9 9Q-1 5 0 0Z"/>
        <path fill="#ffaf33" d="M-7 11H7L5 24H-5Z"/>
        <path class="kilau" fill="${putih}" d="M0 10Q7 18 0 25Q-7 18 0 10"/>
        <path stroke="${emas}" stroke-width="2" d="M-10 9H10M-8 25H8M0 30V35"/>`;
}

function ketupat() {
    return `<path d="M-2 23L-8 39L-2 36L1 26L3 39L8 44L4 25" fill="#007e53"/>
        <g transform="rotate(45)" stroke="#096643" stroke-width=".32">
        ${ulang(16, i => `<rect x="${i%4*5}" y="${Math.floor(i/4)*5}" width="5" height="5"
            fill="${['#f3d774','#168b49','#87bd3e','#ffeaaa'][(i%2)+2*(Math.floor(i/4)%2)]}"/>`)}</g>`;
}

function tali(warna, lampu=false) {
    const y = x => 13 - Math.pow(x-112,2)/710;
    return `<path d="M-6 -7Q112 33 230 -7" fill="none" stroke="#24534c" stroke-width="1.3"/>
        ${ulang(17,i=>{
            const x=i*14, c=warna[i%warna.length];
            return `<g transform="translate(${x} ${y(x)}) rotate(${(112-x)*.15})">${lampu ?
                `<path stroke="#164b39" stroke-width="3" d="M0 0V4"/><g class="kilau" style="animation-delay:-${i%4*.65}s">
                <circle cy="6" r="6" fill="${c}" opacity=".3"/><circle cy="6" r="3" fill="${c}"/>
                <circle cx="-1" cy="5" r=".95" fill="white"/></g>` :
                `<path fill="${c}" d="M-6 0H6L0 13Z"/>`}</g>`;
        })}`;
}

function balon(warna) {
    return `<g class="apung">${ulang(3,i=>`<g transform="translate(${[11,37,23][i]} ${[31,33,22][i]})">
        <path d="M0 14Q${i*8-7} 28 ${[12,-14,0][i]} ${[44,42,53][i]}" fill="none" stroke="#fff2d7" stroke-width=".9"/>
        <path fill="${warna[i]}" d="M0 14L-3 18H3Z"/>
        <ellipse rx="10" ry="14" fill="${warna[i]}"/>
        <path d="M-6 -4Q-6 -8 -3 -9" stroke="white" opacity=".75" stroke-linecap="round" stroke-width="2.5" fill="none"/>
        </g>`)}</g>`;
}

function kembang(x,y,r,warna,tunda) {
    return `<g transform="translate(${x} ${y}) scale(${r})"><g class="letup" style="animation-delay:-${tunda}s">
        ${ulang(16,i=>`<g transform="rotate(${i*22.5})"><path d="M0 8V${i%2?16:24}" stroke="${warna}" stroke-width="1.6" stroke-linecap="round"/>
        <circle cy="${i%2?21:29}" r="1.3" fill="${putih}"/></g>`)}${bintang(0,0,6)}</g></g>`;
}

function langit(tema) {
    const kilau = `<g class="kilau">${bintang(48,22,4)}${bintang(149,14,3)}${bintang(36,78,3.6)}${bintang(171,31,4)}</g>`;
    const tabur = ulang(20,i=>`<g transform="translate(${(i*43)%209+5} ${(i*11)%40})">
        <g class="tabur" style="animation-delay:-${i*.37}s"><rect width="2.7" height="6" transform="rotate(${i*37})" rx=".6" fill="${pesta[i%4]}"/></g></g>`);
    switch (tema) {
    case 'natal': {
        const bola = warna => `<rect x="-3.5" width="7" height="6" rx="1" fill="${emas}"/>
            <circle cy="13" r="10" fill="${warna}" stroke="#f5c365"/>
            <path d="M-10 13L-5 10L0 14L5 10L10 13" fill="none" stroke="#ffecab" stroke-width="2"/>
            <circle cx="-4" cy="8" r="2.2" fill="white" opacity=".65"/>`;
        return svg(224,90,tali([emas,merah,putih,'#62e7be'],true)+gantung(17,36,bola(merah))+gantung(37,19,bola(hijau),.7)+kilau);
    }
    case 'ramadan':
        return svg(224,90,gantung(17,28,lentera())+gantung(39,7,lentera(),.68)+kilau)
            +svg(70,85,gantung(43,7,lentera(),.86));
    case 'fitri':
        return svg(224,90,gantung(18,29,ketupat())+gantung(40,9,ketupat(),.65)+kilau)
            +svg(70,85,gantung(43,12,ketupat(),.83));
    case 'merdeka':
        return svg(224,90,tali([merah,'#fff']));
    case 'milad':
        return svg(224,90,tali([hijau,emas,putih])+kilau+tabur)+svg(70,90,balon([hijau,putih,emas]));
    case 'ultah':
        return svg(224,90,tabur+balon(pesta))+svg(70,90,balon([pesta[3],emas,pesta[2]]));
    case 'tahunbaru':
        return svg(224,90,`<g class="kembang">${kembang(30,45,.91,emas,1)}${kembang(147,19,.6,'#85ecdb',2.65)}</g>
            <g class="serpih">${tabur}</g>${kilau}`)+svg(70,90,kembang(26,40,1.06,'#ffa9ad',2.9));
    }
}

// Hiasan pelataran memakai proyeksi yang sama dengan fasad. Hanya digambar ulang saat gedung berubah.
function pelataran(tema,g,P,malam) {
    const warna = {natal:[merah,emas,putih,hijau], merdeka:[merah,'white'], ultah:pesta,
        milad:[hijau,emas,putih], fitri:[emas,hijau,putih], ramadan:[emas,putih], tahunbaru:[emas,putih]}[tema];
    const garis = (a,b,c,w) => {
        g.beginPath(); g.moveTo(...a); g.lineTo(...b); g.strokeStyle=c; g.lineWidth=w; g.stroke();
    };
    const isi = (c, titik) => {
        g.beginPath(); titik.forEach(p=>g.lineTo(...p)); g.closePath(); g.fillStyle=c; g.fill();
    };
    const bulat = (x,y,r,c) => {
        g.beginPath(); g.arc(x,y,r,0,2*Math.PI); g.fillStyle=c; g.fill();
    };
    const cahaya = (x,y,r,c) => {
        if (malam) {
            const halo=g.createRadialGradient(x,y,0,x,y,4*r);
            halo.addColorStop(0,'#ffdc78e0');
            halo.addColorStop(1,'#ffcb5600');
            bulat(x,y,4*r,halo);
        }
        bulat(x,y,r,c); bulat(x-.35*r,y-.4*r,.34*r,putih);
    };
    g.save();
    for (let i=0;i<18;i++) {
        const titik = j => P(-57+j*5.2,-36,45-4*Math.sin(j*Math.PI/9));
        garis(titik(i),titik(i+1),tema==='natal'?'#085135':'#584631',tema==='natal'?3:1);
        const c = warna[i%warna.length];
        const [x,y] = titik(i+.5);
        if (['merdeka','milad','ultah'].includes(tema)) isi(c,[titik(i),titik(i+1),[x,y+5]]);
        else cahaya(x,y+1,1.45,c);
    }
    if (tema==='natal') {
        const [x,y] = P(-76,-30,5);
        g.translate(x,y);
        g.fillStyle='#834121'; g.fillRect(-3,-15,6,15);
        for (let j=0;j<4;j++) {
            const r=21-j*3.1, h=-8-j*13;
            isi('#063f36',[[-r,h],[0,h-29],[r,h],[0,h+3]]);
            isi(j%2?'#11825a':'#0e6e51',[[-r,h],[0,h-29],[3,h-5]]);
            isi('#29966a',[[0,h-29],[-r,h],[-r+8,h-6]]);
            for (let i=0;i<5;i++) {
                const u=(i-2)*.36, v=h-4-u*u*8;
                if(i) garis([(u-.36)*r,h-4-(u-.36)**2*8],[u*r,v],emas,.8);
                cahaya(u*r,v,1.9,[merah,putih,emas][(i+j)%3]);
            }
        }
        const kilau=g.createRadialGradient(0,-76,2,0,-76,malam?18:12);
        kilau.addColorStop(0,'#fff8a9');
        kilau.addColorStop(1,'#ffd46c00');
        bulat(0,-76,18,kilau);
        isi('#ffca43',Array.from({length:10},(_,i)=>{
            const a=i*Math.PI/5,r=i%2?3.6:8;
            return [Math.sin(a)*r,-76-Math.cos(a)*r];
        }));
        bulat(0,-76,2.5,putih);
        for(const [dx,w,h,c] of [[-18,13,12,merah],[5,12,10,'#d83745'],[-5,12,8,emas]]) {
            g.fillStyle=c; g.fillRect(dx,-h,w,h);
            g.fillStyle=putih; g.fillRect(dx+w*.42,-h,2,h); g.fillRect(dx,-h+2,w,1.5);
        }
    } else if (tema==='merdeka') {
        const [x,y]=P(-80,-48,4);
        garis([x,y],[x,y-119],'#536679',2.8);
        garis([x-1,y],[x-1,y-119],'#f6f1db',1);
        bulat(x,y-120,2.7,emas);
        for(let i=0;i<34;i++) {
            const h=y-116+Math.sin(i*.18)*2;
            g.fillStyle=merah; g.fillRect(x+1+i,h,1.2,11);
            g.fillStyle='white'; g.fillRect(x+1+i,h+11,1.2,11);
        }
    }
    g.restore();
}

export function pasang(visual,tema) {
    const layer=document.createElement('div');
    layer.className='hiasan-kantor';
    layer.setAttribute('aria-hidden','true');
    layer.innerHTML=langit(tema);
    visual.insertBefore(layer,visual.querySelector('canvas'));
    return (g,P,malam)=>pelataran(tema,g,P,malam);
}
