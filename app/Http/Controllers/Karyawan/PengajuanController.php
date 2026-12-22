<?php

namespace App\Http\Controllers\Karyawan;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;
use App\Exceptions\AturanBisnisException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Karyawan\PengajuanRequest;
use App\Models\PengajuanIzin;
use App\Services\PengajuanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PengajuanController extends Controller
{
    public function __construct(private PengajuanService $service) {}

    public function index(Request $request): View
    {
        $karyawan = Auth::guard('karyawan')->user();
        $filter = $request->validate([
            'jenis' => ['nullable', Rule::in(array_column(JenisPengajuan::cases(), 'value'))],
            'status' => ['nullable', Rule::in([0, 1, 2, 3])],
            'notifikasi' => ['nullable', 'in:1'],
        ]);
        $base = PengajuanIzin::query()->where('nik', $karyawan->nik);
        $daftar = clone $base;
        if (isset($filter['jenis'])) $daftar->where('status', $filter['jenis']);
        if (isset($filter['status'])) $daftar->where('status_approved', $filter['status']);
        if (isset($filter['notifikasi'])) $daftar->notifikasiBelumDibaca();
        $tahun = now()->year;

        return view('karyawan.pengajuan.index', [
            'daftar' => $daftar->latest('tgl_izin')->latest('id')->paginate(10)->withQueryString(),
            'filter' => $filter,
            'statistik' => (clone $base)->selectRaw('status_approved, count(*) as total')->groupBy('status_approved')->pluck('total', 'status_approved'),
            'notifikasi' => (clone $base)->notifikasiBelumDibaca()->count(),
            'tahun' => $tahun,
            'rincian' => $this->service->rincianCuti($karyawan, $tahun),
            'rincianDepan' => $this->service->rincianCuti($karyawan, $tahun + 1),
        ]);
    }

    public function estimasi(Request $request): JsonResponse
    {
        $data = $request->validate(['tgl_izin' => ['required', 'date_format:Y-m-d'], 'tgl_selesai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tgl_izin']]);
        $awal = Carbon::parse($data['tgl_izin'])->startOfDay();
        $akhir = Carbon::parse($data['tgl_selesai'] ?? $data['tgl_izin'])->startOfDay();
        if ($awal->diffInDays($akhir) > (int) config('presensi.izin.maks_rentang_hari')) {
            return response()->json(['message' => 'Rentang tanggal terlalu panjang.'], 422);
        }
        return response()->json(['hari' => $this->service->hitungHariKerja(Auth::guard('karyawan')->user(), $awal, $akhir)])->header('Cache-Control', 'private, no-store');
    }

    public function pratinjau(PengajuanRequest $request): JsonResponse
    {
        try {
            $hasil = $this->service->pratinjau(Auth::guard('karyawan')->user(), $request->validated(), $request->file('lampiran'));
            return response()->json(['data' => $hasil])->header('Cache-Control', 'private, no-store');
        } catch (AturanBisnisException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function bacaNotifikasi(Request $request, PengajuanIzin $pengajuan): RedirectResponse
    {
        abort_unless($pengajuan->nik === Auth::guard('karyawan')->user()->nik, 404);
        $data = $request->validate(['keputusan' => ['required', 'string', 'max:40']]);
        // Jangan menandai keputusan yang lebih baru sebagai terbaca dari halaman lama.
        PengajuanIzin::query()->whereKey($pengajuan->getKey())->where('nik', $pengajuan->nik)
            ->notifikasiBelumDibaca()->where('diputuskan_pada', $data['keputusan'])
            ->update(['notifikasi_dibaca_pada' => now()]);
        return redirect()->route('izin.index', ['notifikasi' => 1]);
    }

    public function create(): View
    {
        $karyawan = Auth::guard('karyawan')->user();

        $tahun = now()->year;

        return view('karyawan.pengajuan.create', [
            'jenis' => JenisPengajuan::cases(),
            'tahun' => $tahun,
            'rincian' => $this->service->rincianCuti($karyawan, $tahun),
            'rincianDepan' => $this->service->rincianCuti($karyawan, $tahun + 1),
        ]);
    }

    public function store(PengajuanRequest $request): RedirectResponse
    {
        try {
            $p = $this->service->ajukan(Auth::guard('karyawan')->user(), $request->validated(), $request->file('lampiran'));
        } catch (AturanBisnisException $e) {
            return back()->withInput()->with('galat', $e->getMessage());
        }

        $pesan = 'Pengajuan terkirim ke Direksi dan menunggu persetujuan.';
        if ($p->potong_cuti && $p->jenis() !== JenisPengajuan::Cuti) {
            $pesan .= " Karena tanpa surat/keterangan, {$p->jumlah_hari} hari ini memotong cuti tahunan Anda.";
        }
        if ($p->hari_pinjam > 0) {
            $pesan .= " {$p->hari_pinjam} hari dipotong dari jatah cuti ".(Carbon::parse($p->tgl_izin)->year + 1).'.';
        }

        return redirect()->route('izin.index')->with('sukses', $pesan);
    }

    public function batal(PengajuanIzin $pengajuan): RedirectResponse
    {
        try {
            $this->service->batal(Auth::guard('karyawan')->user(), $pengajuan);
        } catch (AturanBisnisException $e) {
            return back()->with('galat', $e->getMessage());
        }

        return back()->with('sukses', 'Pengajuan dibatalkan.');
    }
}
