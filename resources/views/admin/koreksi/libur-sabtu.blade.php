@php
    $tglLibur = \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('l, d F Y');
    $batal = $pengecualian !== null;
@endphp
<section class="card mb-3" aria-labelledby="judul-libur">
    <div class="card-body">
        <div class="d-flex align-items-start gap-3">
            <span class="avatar bg-green-lt" aria-hidden="true"><i class="ti ti-calendar-off fs-2"></i></span>
            <div class="flex-fill">
                <div class="d-flex gap-2 align-items-center flex-wrap mb-1">
                    <h3 id="judul-libur" class="card-title mb-0">{{ $batal ? 'Libur Sabtu perorangan' : 'Koreksi libur Sabtu' }}</h3>
                    @if ($batal)<span class="badge bg-green-lt">Libur</span>@endif
                </div>
                <div>{{ $karyawan->nama_lengkap }} · {{ $tglLibur }}</div>
            </div>
        </div>
        @if ($batal)
            <p class="mt-3 mb-1 text-break">{{ $pengecualian->alasan }}</p>
            <div class="small text-secondary">{{ $pengecualian->pembuat?->name }} · {{ $pengecualian->created_at->format('d/m/Y H:i') }} WITA</div>
        @endif
        @if ($kendala)
            <p class="mt-3 mb-0 text-secondary">{{ $kendala }}</p>
        @else
            <p class="mt-3 mb-2">{{ $batal
                ? 'Tanggal ini tidak dihitung sebagai alpa. Jika dibatalkan, rekap kembali mengikuti jadwal semula dan alpa bisa muncul kembali.'
                : 'Hanya berlaku pada tanggal ini. Tidak dihitung sebagai alpa, tidak memotong cuti, dan tidak mengubah giliran Sabtu berikutnya.' }}</p>
            <details @if ($errors->has('alasan_libur')) open @endif>
                <summary class="btn {{ $batal ? 'btn-outline-danger' : 'btn-outline-success' }}">
                    {{ $batal ? 'Batalkan libur Sabtu' : 'Tandai libur Sabtu' }}
                </summary>
                <form method="POST" action="{{ route('panel.koreksi.libur-sabtu') }}" class="mt-3"
                      onsubmit="return confirm('{{ $batal ? 'Batalkan koreksi libur dan gunakan kembali jadwal karyawan?' : 'Tetapkan libur hanya untuk karyawan dan tanggal ini?' }}')">
                    @csrf
                    <input type="hidden" name="nik" value="{{ $karyawan->nik }}">
                    <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                    <input type="hidden" name="aksi" value="{{ $batal ? 'batal' : 'tetapkan' }}">
                    @if ($batal)<input type="hidden" name="id_batal" value="{{ $pengecualian->id }}">@endif
                    <label class="form-label required" for="alasan_libur">{{ $batal ? 'Alasan pembatalan' : 'Alasan libur' }}</label>
                    <textarea id="alasan_libur" class="form-control" rows="2" minlength="10" maxlength="500" required name="alasan_libur"
                        placeholder="{{ $batal ? 'Contoh: tanggal libur yang dipilih keliru.' : 'Contoh: jadwal libur dikonfirmasi kepala cabang.' }}">{{ old('alasan_libur') }}</textarea>
                    <div class="form-hint mb-3">Minimal 10 karakter. Alasan hanya untuk catatan internal.</div>
                    <button type="submit" class="btn {{ $batal ? 'btn-danger' : 'btn-success' }}">{{ $batal ? 'Konfirmasi pembatalan' : 'Simpan libur Sabtu' }}</button>
                </form>
            </details>
        @endif
    </div>
</section>
