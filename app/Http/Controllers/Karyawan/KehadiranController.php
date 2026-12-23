<?php

namespace App\Http\Controllers\Karyawan;

use App\Http\Controllers\Controller;
use App\Services\KehadiranService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Rekan satu cabang yang sudah atau belum hadir hari ini. */
class KehadiranController extends Controller
{
    public function __invoke(Request $request, KehadiranService $kehadiran): Response
    {
        $karyawan = $request->user('karyawan')->load('cabang');

        return response()->view('karyawan.kehadiran', $kehadiran->hariIni($karyawan) + [
            'cabang' => $karyawan->cabang?->nama_cabang,
        ])->header('Cache-Control', 'private, no-store');
    }
}
