@extends('layouts.admin')
@section('judul', 'Atur Skema Uang Harian')
@push('head')
<link rel="stylesheet" href="{{ asset('assets/css/rekap-tunjangan.css') }}?v={{ filemtime(public_path('assets/css/rekap-tunjangan.css')) }}">
@endpush
@section('content')
@php
    use App\Enums\JenisSkema;
    $hr = auth('user')->user()->isHr();
    $pilih = old('jenis', $skema->jenis->value);
    $titik = static fn ($n) => is_numeric($n) ? number_format((int) $n, 0, ',', '.') : $n;
    $namaBulan = static fn (string $b) => \Illuminate\Support\Carbon::createFromFormat('!Y-m', $b)->translatedFormat('F Y');
@endphp
<div class="rt rt-skema">
    <div class="rt-flex mb-3">
        <div><h2>{{ $karyawan->nama_lengkap }} @unless ($karyawan->aktif) · Nonaktif @endunless</h2>
        <span class="rt-note">{{ implode(' · ', array_filter([$karyawan->nik, $karyawan->jabatan, $karyawan->cabang?->nama_cabang])) }}</span></div>
        <a class="btn" href="{{ route('panel.dompet.skema.index') }}">← Kembali ke daftar</a>
    </div>

    @if ($hr)
    <form method="POST" action="{{ route('panel.dompet.skema.update', $karyawan) }}" class="rt-box mb-3" id="form-skema">
        @csrf @method('PUT')
        <fieldset>
            <legend>Skema</legend>
            @foreach (JenisSkema::cases() as $j)
                <div class="rt-pilihan">
                    <label>
                        <input type="radio" class="form-check-input" name="jenis" value="{{ $j->value }}" required @checked($pilih === $j->value)>
                        <span><strong>{{ $j->label() }}</strong><span class="rt-note">{{ $j->keterangan() }}</span></span>
                    </label>
                    @if ($j !== JenisSkema::MobilKantor)
                        @php
                            $kolom = $j === JenisSkema::Harian ? 'tambahan' : 'bulanan';
                            $awal = $skema->jenis === $j && $skema->nominal > 0 ? $skema->nominal : ($j === JenisSkema::Bulanan ? \App\Models\SkemaTunjangan::USULAN_BULANAN : '');
                        @endphp
                        <div class="rt-nominal" data-untuk="{{ $j->value }}">
                            <label for="{{ $kolom }}">{{ $kolom === 'tambahan' ? 'Tambahan per bulan (opsional)' : 'Nominal per bulan' }}</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input id="{{ $kolom }}" name="{{ $kolom }}" inputmode="numeric" autocomplete="off" maxlength="13"
                                       class="form-control @error($kolom) is-invalid @enderror" value="{{ $titik(old($kolom, $awal)) }}"
                                       @if ($kolom === 'tambahan') placeholder="Contoh {{ $titik(\App\Models\SkemaTunjangan::USULAN_TAMBAHAN) }}" @endif>
                            </div>
                            @error($kolom)<div class="text-danger small mt-1" role="alert">{{ $message }}</div>@enderror
                        </div>
                    @endif
                </div>
            @endforeach
        </fieldset>
        <div class="rt-mulai">
            <label for="berlaku_mulai">Berlaku mulai bulan</label>
            <input type="month" id="berlaku_mulai" name="berlaku_mulai" required class="form-control @error('berlaku_mulai') is-invalid @enderror"
                   min="{{ now()->startOfMonth()->subYear()->format('Y-m') }}" max="{{ now()->startOfMonth()->addYear()->format('Y-m') }}"
                   value="{{ old('berlaku_mulai', now()->format('Y-m')) }}">
            @error('berlaku_mulai')<div class="text-danger small mt-1" role="alert">{{ $message }}</div>@enderror
            <p class="rt-note mb-0 mt-2">Skema berlaku untuk satu bulan penuh dan seterusnya. Memilih bulan lampau mengubah rekap bulan tersebut.</p>
        </div>
        <button class="btn btn-primary">Simpan skema</button>
    </form>
    @else
        <p class="rt-box mb-3">Skema saat ini: <strong>{{ $skema->ringkas() }}</strong>. Hanya HR yang dapat mengubahnya.</p>
    @endif

    <div class="rt-box rt-list">
        <div class="rt-flex"><h2>Riwayat skema</h2></div>
        <div class="rt-scroll" tabindex="0">
            <table>
                <thead><tr><th>Berlaku mulai</th><th class="rt-unit">Skema</th><th></th></tr></thead>
                <tbody>
                @forelse ($riwayat as $r)
                    <tr>
                        <td>{{ $namaBulan($r->berlaku_mulai) }}</td>
                        <td class="rt-unit">{{ $r->ringkas() }}</td>
                        <td>
                            @if ($hr)
                            <form method="POST" action="{{ route('panel.dompet.skema.destroy', [$karyawan, $r]) }}" onsubmit="return confirm('Hapus skema mulai {{ $namaBulan($r->berlaku_mulai) }}? Rekap sejak bulan itu akan dihitung ulang.')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3">Belum pernah diatur. Karyawan ini memakai uang harian biasa.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
(() => {
    const form = document.getElementById('form-skema');
    if (!form) return;
    const tampil = () => form.querySelectorAll('[data-untuk]').forEach(el => {
        const aktif = form.elements.jenis.value === el.dataset.untuk;
        el.hidden = !aktif;
        el.querySelector('input').disabled = !aktif;
    });
    form.addEventListener('change', tampil);
    form.querySelectorAll('[inputmode=numeric]').forEach(el => el.addEventListener('blur', () => {
        const angka = el.value.replace(/\./g, '').trim();
        if (/^\d+$/.test(angka)) el.value = Number(angka).toLocaleString('id-ID');
    }));
    tampil();
})();
</script>
@endpush
