@extends('layouts.admin')
@section('judul', 'Input cuti karyawan')
@section('aksi')
    <a class="btn btn-outline-primary" href="{{ route('panel.pengajuan.index') }}"><i class="ti ti-arrow-left me-1" aria-hidden="true"></i>Daftar pengajuan</a>
@endsection

@push('head')
<style>
    .cuti-admin { max-width: 1120px; }
    .cuti-admin .cuti-note { background: var(--panel-soft); color: var(--panel-green); border-radius: 12px; padding: 14px 16px; line-height: 1.55; }
    .cuti-admin .cuti-title { font-size: 17px; line-height: 1.4; font-weight: 700; margin: 0 0 16px; }
    .cuti-admin .cuti-info { color: var(--panel-muted); font-size: 13px; }
    .cuti-admin .cuti-summary { padding: 18px; background: var(--panel-soft); color: var(--panel-green); border-radius: 12px; }
    .cuti-admin .cuti-summary strong { display: block; font-size: 21px; margin-top: 4px; }
    .cuti-admin .cuti-summary span { font-size: 13px; }
    .cuti-admin dl > div { display: flex; justify-content: space-between; gap: 14px; padding: 11px 0; border-bottom: 1px solid var(--panel-line); }
    .cuti-admin dt { font-weight: 400; color: var(--panel-muted); }
    .cuti-admin dd { margin: 0; font-weight: 600; text-align: right; max-width: 66%; overflow-wrap: anywhere; }
    .cuti-admin .cuti-summary, .cuti-admin select { overflow-wrap: anywhere; min-width: 0; }
    .cuti-admin .form-control, .cuti-admin .form-select { width: 100%; min-width: 0; }
    .cuti-admin [inert] { opacity: .75; }
    .cuti-admin #ringkasan-cuti { scroll-margin-top: 96px; }
</style>
@endpush

@section('content')
<form method="POST" enctype="multipart/form-data" id="cuti-admin" class="cuti-admin" action="{{ route('panel.pengajuan.cuti.store') }}" data-preview="{{ route('panel.pengajuan.cuti.pratinjau') }}">
    @csrf
    <div class="row g-3 align-items-start">
        <div class="col-lg-7">
            <div class="card card-body" id="isian-cuti">
                <h2 class="cuti-title">Data pengajuan</h2>
                <p class="cuti-note">Anda bisa memilih tanggal yang sudah lewat. Pengajuan langsung muncul di riwayat karyawan. Cuti masuk ke rekap setelah disetujui Direksi.</p>
                <div class="mb-3">
                    <label for="cuti-nik" class="form-label">Karyawan</label>
                    @if ($daftar->count() > 10)
                        <input type="search" id="cari-karyawan" class="form-control mb-2" placeholder="Cari nama, NIK, atau cabang" aria-label="Cari karyawan" autocomplete="off">
                    @endif
                    <select class="form-select" id="cuti-nik" name="nik" required>
                        <option value="">Pilih karyawan aktif</option>
                        @foreach ($daftar as $k)
                            <option value="{{ $k->nik }}" @selected(old('nik') === $k->nik)>{{ $k->nama_lengkap }} · {{ $k->nik }} · {{ $k->kode_cabang }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="cuti-jenis">Jenis cuti</label>
                    <select class="form-select" name="jenis" id="cuti-jenis" required aria-describedby="aturan-cuti">
                        <option value="3" @selected(old('jenis', 3) == 3)>Cuti Tahunan</option>
                        <option value="7" @selected(old('jenis') == 7)>Cuti Menikah</option>
                        <option value="5" @selected(old('jenis') == 5)>Cuti Melahirkan</option>
                        <option value="6" @selected(old('jenis') == 6)>Perpanjangan Cuti Melahirkan</option>
                    </select>
                    <div class="cuti-info mt-1" id="aturan-cuti" aria-live="polite"></div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label for="cuti-mulai" class="form-label">Tanggal mulai</label>
                        <input class="form-control" id="cuti-mulai" type="date" name="tgl_izin" value="{{ old('tgl_izin') }}" min="1900-01-01" required>
                    </div>
                    <div class="col-sm-6" id="akhir-cuti">
                        <label for="cuti-selesai" class="form-label">Tanggal selesai</label>
                        <input class="form-control" id="cuti-selesai" type="date" name="tgl_selesai" value="{{ old('tgl_selesai') }}">
                        <div class="cuti-info mt-1" id="satu-hari">Kosongkan untuk 1 hari.</div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="cuti-alasan">Alasan pencatatan</label>
                    <textarea class="form-control" id="cuti-alasan" name="keterangan" rows="3" minlength="5" maxlength="450" required placeholder="Contoh: Karyawan sudah menyampaikan cuti kepada atasan, tetapi lupa mengajukan di aplikasi.">{{ old('keterangan') }}</textarea>
                    <div class="cuti-info mt-1">Keterangan ini dapat dibaca karyawan dan Direksi.</div>
                </div>
                <label class="form-label" for="cuti-file" id="label-file">Lampiran pendukung (opsional)</label>
                <input type="file" class="form-control" name="lampiran" id="cuti-file" accept=".jpg,.jpeg,.png,.pdf">
                <div class="cuti-info mt-1">JPG, PNG atau PDF · maksimal {{ config('presensi.izin.lampiran_maks_kb') }} KB</div>
            </div>
        </div>
        <div class="col-lg-5">
            <section class="card card-body" id="ringkasan-cuti" tabindex="-1" aria-labelledby="judul-ringkasan">
                <h2 class="cuti-title" id="judul-ringkasan">Ringkasan cuti</h2>
                <div aria-live="polite">
                    <div class="cuti-summary mb-3" id="cuti-awal">
                        <b>Periksa sebelum mengirim</b>
                        <div class="mt-1">Pilih karyawan dan tanggal untuk memeriksa jadwal kerja, saldo, dan kemungkinan bentrok.</div>
                    </div>
                    <div id="cuti-hasil" hidden>
                        <div class="cuti-summary">
                            <span id="cuti-pemilik"></span>
                            <strong id="cuti-hari"></strong>
                            <span id="cuti-periode"></span>
                        </div>
                        <dl class="mb-3">
                            <div><dt>Jenis cuti</dt><dd id="cuti-nama"></dd></div>
                            <div><dt id="cuti-tahun">Saldo awal</dt><dd id="cuti-saldo"></dd></div>
                            <div><dt>Potongan tahun ini</dt><dd id="cuti-potong"></dd></div>
                            <div><dt id="cuti-depan">Pinjaman</dt><dd id="cuti-pinjam"></dd></div>
                            <div><dt>Sisa saldo</dt><dd id="cuti-sisa"></dd></div>
                        </dl>
                    </div>
                </div>
                <div class="alert alert-danger" role="alert" id="cuti-error" hidden></div>
                <p class="cuti-info">Selama menunggu keputusan Direksi, sistem mencadangkan saldo cuti tahunan yang terpakai. Saldo kembali jika pengajuan ditolak atau dibatalkan.</p>
                <button type="button" class="btn btn-outline-primary mb-2" id="cuti-edit" hidden>Ubah isian</button>
                <button class="btn btn-primary" type="submit" id="cuti-kirim" @disabled($daftar->isEmpty())>Kirim ke Direksi</button>
                @if ($daftar->isEmpty())<p class="text-secondary mt-2 mb-0">Belum ada karyawan aktif.</p>@endif
            </section>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(() => {
    const el = id => document.getElementById(id);
    const form = el('cuti-admin'), fields = el('isian-cuti'), submit = el('cuti-kirim');
    const jenis = el('cuti-jenis'), mulai = el('cuti-mulai'), akhir = el('cuti-selesai');
    const file = el('cuti-file'), nik = el('cuti-nik'), search = el('cari-karyawan');
    const aturan = {
        3: 'Mengurangi saldo sesuai jumlah hari kerja. Pisahkan pengajuan jika berbeda tahun.',
        7: 'Maksimal {{ (int) config("presensi.izin.menikah_maks_hari") }} hari kerja tanpa mengurangi saldo tahunan.',
        5: 'Sistem menghitung tanggal selesai untuk 3 bulan kalender. Saldo tahunan tetap.',
        6: 'Mulai sehari setelah cuti yang disetujui berakhir. Surat dokter dan tanggal selesai wajib diisi.'
    };
    const tanggal = s => new Date(s + 'T00:00:00').toLocaleDateString('id-ID', {day:'numeric', month:'short', year:'numeric'});
    const hari = n => n + ' hari';
    let siap = false, sibuk = false;
    if (search) {
        const semua = Array.from(nik.options).slice(1);
        search.addEventListener('input', () => {
            const kata = search.value.trim().toLowerCase();
            const pilihan = semua.filter(o => o.text.toLowerCase().includes(kata));
            nik.replaceChildren(new Option(pilihan.length ? 'Pilih karyawan aktif' : 'Karyawan tidak ditemukan', ''), ...pilihan);
            nik.value = '';
        });
        search.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); nik.focus(); } });
    }
    function sesuaikan() {
        el('aturan-cuti').textContent = aturan[jenis.value];
        el('akhir-cuti').hidden = akhir.disabled = jenis.value === '5';
        el('satu-hari').hidden = akhir.required = file.required = jenis.value === '6';
        el('label-file').textContent = file.required ? 'Surat dokter (wajib)' : 'Lampiran pendukung (opsional)';
        akhir.min = mulai.value;
    }
    function tinjau(aktif) {
        siap = aktif;
        fields.inert = aktif;
        el('cuti-awal').hidden = aktif;
        el('cuti-hasil').hidden = el('cuti-edit').hidden = !aktif;
        submit.textContent = aktif ? 'Kirim ke Direksi' : 'Tinjau pengajuan';
    }
    function ringkasan({data:d, nama, nik}) {
        el('cuti-pemilik').textContent = nama + ' · ' + nik;
        el('cuti-hari').textContent = hari(d.hari) + ' kerja';
        el('cuti-periode').textContent = tanggal(d.mulai) + (d.selesai === d.mulai ? '' : ' – ' + tanggal(d.selesai));
        el('cuti-nama').textContent = d.jenis === 3 ? 'Cuti Tahunan' : d.jenis_label;
        el('cuti-tahun').textContent = 'Saldo awal ' + d.tahun;
        el('cuti-saldo').textContent = hari(d.sisa);
        el('cuti-potong').previousElementSibling.textContent = 'Potongan ' + d.tahun;
        el('cuti-potong').textContent = d.potong_cuti ? hari(d.hari - d.pinjam) : 'Tidak ada';
        el('cuti-depan').textContent = 'Pinjaman ' + (d.tahun + 1);
        el('cuti-pinjam').textContent = hari(d.pinjam);
        el('cuti-sisa').textContent = hari(d.sisa_setelah);
    }
    jenis.addEventListener('change', sesuaikan);
    mulai.addEventListener('change', sesuaikan);
    el('cuti-edit').onclick = () => { tinjau(false); nik.focus(); };
    form.addEventListener('submit', async e => {
        if (sibuk) { e.preventDefault(); return; }
        sibuk = submit.disabled = true;
        if (siap) { submit.textContent = 'Mengirim…'; return; }
        e.preventDefault();
        el('cuti-error').hidden = true;
        submit.textContent = 'Memeriksa…';
        fields.inert = true;
        const req = new AbortController();
        const timer = setTimeout(() => req.abort(), 30000);
        try {
            const res = await fetch(form.dataset.preview, {method:'POST', body:new FormData(form), signal:req.signal, headers:{Accept:'application/json'}});
            if ([401,419].includes(res.status)) throw Error('Sesi berakhir. Muat ulang dan masuk kembali.');
            const hasil = await res.json();
            if (!res.ok) throw Error(Object.values(hasil.errors || {}).flat().join(' ') || hasil.message || 'Periksa kembali isian.');
            ringkasan(hasil);
            tinjau(true);
        } catch (err) {
            tinjau(false);
            el('cuti-error').textContent = err.name === 'Error' ? err.message : 'Pratinjau belum tersedia. Periksa koneksi lalu coba lagi.';
            el('cuti-error').hidden = false;
        } finally {
            clearTimeout(timer);
            sibuk = submit.disabled = false;
            el('ringkasan-cuti').focus();
        }
    });
    function reset() {
        sibuk = false;
        submit.disabled = nik.options.length === 1 && !search;
        sesuaikan();
        tinjau(false);
    }
    reset();
    window.addEventListener('pageshow', e => { if (e.persisted) reset(); });
})();
</script>
@endpush
