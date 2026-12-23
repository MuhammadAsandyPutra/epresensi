<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KaryawanRequest;
use App\Models\Cabang;
use App\Models\Departemen;
use App\Models\Karyawan;
use App\Models\LogAktivitas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KaryawanController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'kode_dept' => ['nullable', 'string', 'max:10'],
            'kode_cabang' => ['nullable', 'string', 'max:10'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
        ]);

        $daftar = Karyawan::query()->with('departemen', 'cabang')
            ->when($f['cari'] ?? null, fn ($q, $c) => $q->where(fn ($w) => $w->where('nama_lengkap', 'like', "%{$c}%")->orWhere('nik', 'like', "%{$c}%")))
            ->when($f['kode_dept'] ?? null, fn ($q, $d) => $q->where('kode_dept', $d))
            ->when($f['kode_cabang'] ?? null, fn ($q, $c) => $q->where('kode_cabang', $c))
            ->when($f['status'] ?? null, fn ($q, $s) => $q->where('aktif', $s === 'aktif'))
            ->orderBy('nama_lengkap')->paginate(15)->withQueryString();

        return view('admin.karyawan.index', [
            'daftar' => $daftar,
            'filter' => $f,
            'departemenList' => Departemen::query()->orderBy('nama_dept')->get(),
            'cabangList' => Cabang::query()->orderBy('nama_cabang')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.karyawan.form', $this->opsiForm(new Karyawan(['aktif' => true])));
    }

    public function store(KaryawanRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['foto', 'cabang_tambahan']);
        $data['aktif'] = $request->boolean('aktif', true);
        $data['boleh_presensi_luar'] = $request->boolean('boleh_presensi_luar');
        $data['jatah_cuti'] = $request->input('jatah_cuti') ?: config('presensi.cuti.jatah_tahunan');

        $karyawan = DB::transaction(function () use ($data, $request) {
            $karyawan = new Karyawan();
            $this->simpanData($karyawan, $data);
            $this->simpanCabangTambahan($request, $karyawan);

            return $karyawan;
        });
        $this->simpanFoto($request, $karyawan);
        LogAktivitas::catat('karyawan.tambah', "{$karyawan->nik} - {$karyawan->nama_lengkap}");

        return redirect()->route('panel.karyawan.index')->with('sukses', 'Karyawan ditambahkan. Atur jadwal kerjanya bila berbeda dari Senin-Jumat.');
    }

    public function edit(Karyawan $karyawan): View
    {
        return view('admin.karyawan.form', $this->opsiForm($karyawan));
    }

    public function update(KaryawanRequest $request, Karyawan $karyawan): RedirectResponse
    {
        $data = $request->safe()->except(['foto', 'password', 'cabang_tambahan']);
        $data['aktif'] = $request->boolean('aktif');
        $data['boleh_presensi_luar'] = $request->boolean('boleh_presensi_luar');
        $data['jatah_cuti'] = $request->input('jatah_cuti') ?: config('presensi.cuti.jatah_tahunan');
        $sandiDiubahHr = $request->filled('password');
        if ($sandiDiubahHr) {
            $data['password'] = $request->input('password');
            $data['password_diganti_pada'] = null; // sandi dari HR = sementara; karyawan wajib menggantinya
        }

        DB::transaction(function () use ($data, $request, $karyawan, $sandiDiubahHr) {
            Karyawan::query()->lockForUpdate()->findOrFail($karyawan->nik);
            $this->simpanData($karyawan, $data);
            $this->simpanCabangTambahan($request, $karyawan);
            if ($sandiDiubahHr) {
                $karyawan->passkeys()->delete(); // sandi diganti HR (mis. akun diambil alih/perangkat hilang): biometrik lama dicabut
            }
        });
        $this->simpanFoto($request, $karyawan);
        LogAktivitas::catat('karyawan.ubah', "{$karyawan->nik} - {$karyawan->nama_lengkap}");

        return redirect()->route('panel.karyawan.index')->with('sukses', 'Data karyawan diperbarui.');
    }

    /** Data karyawan tidak dihapus (riwayat presensi harus utuh); cukup dinonaktifkan. */
    public function destroy(Karyawan $karyawan): RedirectResponse
    {
        $karyawan->update(['aktif' => false]);
        LogAktivitas::catat('karyawan.nonaktif', "{$karyawan->nik} - {$karyawan->nama_lengkap}");

        return back()->with('sukses', "{$karyawan->nama_lengkap} dinonaktifkan. Riwayat presensinya tetap tersimpan.");
    }

    public function resetPassword(Karyawan $karyawan): RedirectResponse
    {
        $baru = Str::password(10, symbols: false);
        $karyawan->setelSandiSementara($baru); // juga mencabut biometrik lama
        LogAktivitas::catat('karyawan.reset-password', "{$karyawan->nik} - {$karyawan->nama_lengkap} (biometrik dicabut)");

        return back()->with('sukses', "Kata sandi {$karyawan->nama_lengkap} direset menjadi: {$baru} (catat dan sampaikan ke karyawan). Karyawan akan diminta menggantinya saat masuk, dan biometrik lamanya dicabut.");
    }

    private function simpanData(Karyawan $karyawan, array $data): void
    {
        // Tetap di luar $fillable. Form lama yang tidak mengirim kolom ini tidak menghapus nilainya.
        if (array_key_exists('ulang_tahun', $data)) {
            $karyawan->ulang_tahun = $data['ulang_tahun'];
            unset($data['ulang_tahun']);
        }
        $karyawan->fill($data)->save();
    }

    private function opsiForm(Karyawan $karyawan): array
    {
        return [
            'karyawan' => $karyawan,
            'departemenList' => Departemen::query()->orderBy('nama_dept')->get(),
            'cabangList' => Cabang::query()->orderBy('nama_cabang')->get(),
        ];
    }

    private function simpanCabangTambahan(KaryawanRequest $request, Karyawan $karyawan): void
    {
        $kode = $request->validated('cabang_tambahan');
        if ($kode !== null) {
            $karyawan->cabangTambahan()->sync(array_filter(
                $kode,
                fn ($cabang) => $cabang !== null && $cabang !== $karyawan->kode_cabang,
            ));
        }
    }

    private function simpanFoto(KaryawanRequest $request, Karyawan $karyawan): void
    {
        if (! $request->hasFile('foto')) {
            return;
        }
        $disk = config('presensi.foto.disk');
        if ($karyawan->foto) {
            Storage::disk($disk)->delete($karyawan->foto);
        }
        $karyawan->update(['foto' => $request->file('foto')->store('profil', $disk)]);
    }
}
