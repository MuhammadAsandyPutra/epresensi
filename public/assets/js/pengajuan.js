(() => {
    'use strict';
    const form = document.getElementById('leave-form');
    if (!form) return;
    const q = id => document.getElementById(id);
    const fields = q('leave-fields'), review = q('leave-review'), submit = q('leave-submit');
    const start = q('tgl_izin'), end = q('tgl_selesai'), reason = q('keterangan'), file = q('lampiran'), location = q('lokasi_tugas');
    let reviewed = false, busy = false, estimateRequest = null, timer;
    submit.textContent = 'Tinjau pengajuan';
    function policy() {
        const kind = form.querySelector('input[name="jenis"]:checked')?.value;
        const tugas = kind === '4';
        q('leave-location').hidden = !tugas;
        location.required = tugas;
        reason.required = tugas;
        q('leave-reason-label').textContent = tugas ? '(wajib)' : '(opsional)';
        q('leave-reason-count').textContent = reason.value.length + '/500 karakter';
        q('leave-policy').textContent = tugas ? 'Tugas luar tetap memerlukan presensi dari lokasi tugas setelah disetujui.'
            : kind === '3' ? 'Cuti mengurangi jatah tahunan. Kekurangan dipinjam dari tahun berikutnya jika tersedia.'
            : file.files.length && reason.value.trim().length >= 5 ? 'Izin/sakit berdokumen: tidak memotong cuti, setelah validasi server.'
            : 'Izin/sakit tanpa keterangan memadai dan surat pendukung memotong jatah cuti.';
    }
    async function estimate() {
        estimateRequest?.abort();
        const req = new AbortController(); estimateRequest = req;
        if (!start.value || (end.value && end.value < start.value)) {q('leave-days').textContent='Pilih periode valid';return;}
        q('leave-days').textContent='Menghitung…';
        try {
            const url = new URL(form.dataset.estimate, window.location.href);
            url.searchParams.set('tgl_izin',start.value);
            if(end.value) url.searchParams.set('tgl_selesai',end.value);
            const response = await fetch(url,{headers:{Accept:'application/json'},credentials:'same-origin',signal:req.signal});
            if(!response.ok) throw Error();
            const data=await response.json();
            if(estimateRequest===req) q('leave-days').textContent=data.hari+' hari kerja';
        } catch {if(estimateRequest===req&&!req.signal.aborted) q('leave-days').textContent='Belum dapat dihitung';}
    }
    function scheduleEstimate(){clearTimeout(timer);estimateRequest?.abort();q('leave-days').textContent='Menghitung…';timer=setTimeout(estimate,250);}
    function edit() {
        reviewed=false;fields.hidden=false;review.hidden=true;submit.textContent='Tinjau pengajuan';
        q('leave-step-title').textContent='Ajukan permohonan';q('leave-step').textContent='Langkah 1/2';q('leave-step-bar').classList.remove('done');
        q('leave-error').hidden=true;
    }
    form.addEventListener('input',policy);
    form.addEventListener('change',policy);
    start.addEventListener('change',()=>{end.min=start.value;if(end.value&&end.value<start.value) end.value=start.value;scheduleEstimate();});
    end.addEventListener('change',scheduleEstimate);
    q('leave-edit').addEventListener('click',edit);
    form.addEventListener('submit',async event=>{
        if(reviewed){submit.disabled=true;return;}
        event.preventDefault();if(busy)return;
        busy=true;submit.disabled=true;submit.textContent='Memeriksa…';q('leave-error').hidden=true;
        const payload=new FormData(form);fields.inert=true;
        try {
            const response=await fetch(form.dataset.preview,{method:'POST',body:payload,headers:{Accept:'application/json'},credentials:'same-origin'});
            const result=await response.json();
            if(!response.ok) throw new Error(Object.values(result.errors||{}).flat().join(' ')||result.message||'Pengajuan tidak valid.');
            const d=result.data;
            if(!d||!Number.isInteger(d.hari)) throw new Error('Data pratinjau tidak valid.');
            const values={...d,potong_cuti:d.potong_cuti?d.hari+' hari':'Tidak memotong',pinjam:d.pinjam+' hari',sisa_setelah:d.sisa_setelah+' hari',lampiran:d.lampiran?'Ada dokumen':'Tidak ada',hari:d.hari+' hari'};
            for(const node of review.querySelectorAll('[data-review]')) node.textContent=values[node.dataset.review]??'—';
            reviewed=true;fields.hidden=true;review.hidden=false;
            q('leave-step-title').textContent='Tinjau pengajuan';q('leave-step').textContent='Langkah 2/2';q('leave-step-bar').classList.add('done');
        }catch(error){q('leave-error').textContent=error.message||'Pratinjau gagal. Silakan coba lagi.';q('leave-error').hidden=false;}
        finally{busy=false;fields.inert=false;submit.disabled=false;submit.textContent=reviewed?'Kirim pengajuan':'Tinjau pengajuan';}
    });
    window.addEventListener('pageshow',()=>{if(!busy)submit.disabled=false;});
    policy();scheduleEstimate();
})();
