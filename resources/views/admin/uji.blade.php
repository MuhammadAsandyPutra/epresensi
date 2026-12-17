@extends('layouts.admin')
@section('judul', 'Uji Notifikasi')
@section('content')
@if(session('hasil_uji'))
<div class="card mb-3"><div class="card-body" role="status">
<h3>Hasil per perangkat</h3>
@foreach(session('hasil_uji') as $baris)
<div>{{ $baris }}</div>
@endforeach
<p class="text-secondary mt-2 mb-0">“Diterima” berarti layanan push menerima pesan. Konfirmasi tampilan di perangkat dengan karyawan. Untuk perangkat kedaluwarsa, aktifkan ulang pengingat.</p>
</div></div>
@endif
@if(!$siap)
<div class="alert alert-warning">Lengkapi konfigurasi VAPID sebelum mengirim.</div>
@endif
@if($errors->any())
<div class="alert alert-danger">{{ $errors->first() }}</div>
@endif
<form id="uji" method="post" action="{{ route('panel.uji.kirim') }}" class="row g-3">
@csrf
<div class="col-lg-7"><div class="card">
<div class="card-body">
<h3>Pilih penerima</h3>
<p class="text-secondary">Pilih hingga 20 karyawan aktif. Karyawan perlu mengaktifkan pengingat pulang di browser terlebih dahulu.</p>
<input type="search" class="form-control" placeholder="Cari nama, NIK atau cabang" aria-label="Cari karyawan">
</div>
<div style="max-height:48vh;overflow:auto" class="list-group list-group-flush">
@foreach($daftar as $k)
@php($n = $jumlah[$k->nik] ?? 0)
<label class="list-group-item align-items-center gap-3" style="display:flex">
<input class="form-check-input m-0" type="checkbox" name="nik[]" value="{{ $k->nik }}" @disabled(!$n || !$siap)>
<span><strong>{{ $k->nama_lengkap }}</strong><small class="d-block text-secondary">{{ $k->nik }} · {{ $k->kode_cabang }}</small></span>
<span class="ms-auto badge {{ $n ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $n ? "$n perangkat" : "Belum aktif" }}</span>
</label>
@endforeach
<p class="p-3" id="kosong" hidden>Tidak ada karyawan yang cocok.</p>
</div></div></div>
<div class="col-lg-5"><div class="card card-body">
<h3>Pratinjau pesan</h3>
<div class="bg-light rounded p-3 mb-3"><strong>E-Presensi BPRS</strong><div>{{ \App\Services\UjiPush::PESAN }}</div></div>
<strong id="total" aria-live="polite"></strong>
<p id="nama" class="text-secondary"></p>
<button class="btn btn-primary" disabled>Kirim uji notifikasi</button>
<small class="mt-2 text-secondary">Pesan dikirim ke semua perangkat terdaftar milik penerima. Jadwal pengingat tetap sama.</small>
</div></div>
</form>
@endsection
@push('scripts')
<script>
(() => {
    const form = document.getElementById('uji');
    const search = form.querySelector('input[type=search]');
    const rows = [...form.querySelectorAll('label')];
    const send = form.querySelector('button');
    function refresh() {
        const selected = rows.filter(row => row.querySelector('input').checked);
        document.getElementById('total').textContent = selected.length + ' / 20 karyawan dipilih';
        document.getElementById('nama').textContent = selected.map(row => row.querySelector('span').innerText.replace(/\n/g,' ')).join(', ');
        send.disabled = !selected.length || selected.length > 20;
        rows.forEach(row => row.classList.toggle('d-none', !row.textContent.toLowerCase().includes(search.value.trim().toLowerCase())));
        document.getElementById('kosong').hidden = rows.some(row => !row.classList.contains('d-none'));
    }
    form.addEventListener('input', refresh);
    form.addEventListener('submit', event => {
        if (send.disabled || !confirm('Kirim pesan uji ke ' + form.querySelectorAll(':checked').length + ' karyawan sekarang?')) {
            event.preventDefault();
            return;
        }
        send.disabled = true;
        send.textContent = 'Mengirim…';
    });
    refresh();
})();
</script>
@endpush
