<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AturanBisnisException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CutiKaryawanRequest;
use App\Models\Karyawan;
use App\Services\PengajuanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CutiKaryawanController extends Controller
{
    public function __construct(private PengajuanService $service) {}

    public function create(): View
    {
        return view('admin.pengajuan.cuti', [
            'daftar' => Karyawan::aktif()->orderBy('nama_lengkap')->get(['nik', 'nama_lengkap', 'kode_cabang']),
        ]);
    }

    public function pratinjau(CutiKaryawanRequest $request): JsonResponse
    {
        $data = $request->validated();
        $k = Karyawan::aktif()->findOrFail($data['nik']);
        try {
            $hasil = $this->service->pratinjau($k, $data, $request->file('lampiran'), admin: $request->user('user'));
        } catch (AturanBisnisException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $hasil, 'nama' => $k->nama_lengkap, 'nik' => $k->nik])
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(CutiKaryawanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $k = Karyawan::aktif()->findOrFail($data['nik']);
        try {
            $p = $this->service->ajukan($k, $data, $request->file('lampiran'), $request->user('user'));
        } catch (AturanBisnisException $e) {
            return back()->withInput()->with('galat', $e->getMessage());
        }

        return redirect()->route('panel.pengajuan.index', ['cari' => $k->nik, 'status' => 0])
            ->with('sukses', "Pengajuan cuti #{$p->id} untuk {$k->nama_lengkap} tercatat dan menunggu keputusan Direksi.");
    }
}
