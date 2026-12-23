<?php

namespace App\Http\Controllers\Admin;

use App\Enums\JenisSkema;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SkemaTunjanganRequest;
use App\Models\Karyawan;
use App\Models\LogAktivitas;
use App\Models\SkemaTunjangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Penerima uang harian, fasilitas mobil, dan nominal bulanan. HR mengubah, Admin hanya melihat. */
class SkemaTunjanganController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', Rule::enum(JenisSkema::class)],
        ]);
        $cari = $filter['cari'] ?? null;
        $orang = Karyawan::query()->aktif()->with('cabang')
            ->when($cari, fn ($q) => $q->where(fn ($w) => $w->where('nama_lengkap', 'like', "%{$cari}%")->orWhere('nik', 'like', "%{$cari}%")))
            ->orderBy('nama_lengkap')->orderBy('nik')->get();
        $bulan = now()->format('Y-m');
        $berlaku = SkemaTunjangan::berlakuPada($bulan, $orang->modelKeys());
        $berikut = SkemaTunjangan::query()->whereIn('nik', $orang->modelKeys())->where('berlaku_mulai', '>', $bulan)
            ->orderByDesc('berlaku_mulai')->get()->keyBy('nik'); // baris terdekat menimpa yang lebih jauh

        $baris = $orang->map(fn (Karyawan $k) => [
            'karyawan' => $k,
            'skema' => $berlaku->get($k->nik) ?? new SkemaTunjangan(),
            'berikut' => $berikut->get($k->nik),
        ]);

        return view('admin.dompet.skema', [
            'filter' => $filter,
            'jumlah' => $baris->countBy(fn ($b) => $b['skema']->jenis->value),
            'total' => $baris->count(),
            'baris' => isset($filter['jenis']) ? $baris->filter(fn ($b) => $b['skema']->jenis->value === $filter['jenis']) : $baris,
        ]);
    }

    public function edit(Karyawan $karyawan): View
    {
        return view('admin.dompet.skema-form', [
            'karyawan' => $karyawan->load('cabang', 'departemen'),
            'skema' => SkemaTunjangan::berlakuPada(now()->format('Y-m'), [$karyawan->nik])->get($karyawan->nik) ?? new SkemaTunjangan(),
            'riwayat' => $karyawan->skemaTunjangan()->get(),
        ]);
    }

    public function update(SkemaTunjanganRequest $request, Karyawan $karyawan): RedirectResponse
    {
        $skema = SkemaTunjangan::query()->updateOrCreate(
            ['nik' => $karyawan->nik, 'berlaku_mulai' => $request->validated('berlaku_mulai')],
            ['jenis' => $request->validated('jenis'), 'nominal' => $request->nominal()],
        );
        LogAktivitas::catat('dompet.skema', "{$karyawan->nik} - {$karyawan->nama_lengkap}: {$skema->ringkas()} mulai {$skema->berlaku_mulai}");

        return redirect()->route('panel.dompet.skema.edit', $karyawan)
            ->with('sukses', "Skema {$karyawan->nama_lengkap} disimpan: {$skema->ringkas()}.");
    }

    public function destroy(Karyawan $karyawan, SkemaTunjangan $skema): RedirectResponse
    {
        abort_unless($skema->nik === $karyawan->nik, 404);
        $skema->delete();
        LogAktivitas::catat('dompet.skema-hapus', "{$karyawan->nik} - {$karyawan->nama_lengkap}: {$skema->ringkas()} mulai {$skema->berlaku_mulai}");

        return back()->with('sukses', 'Perubahan skema dihapus. Rekap kembali mengikuti skema sebelumnya.');
    }
}
