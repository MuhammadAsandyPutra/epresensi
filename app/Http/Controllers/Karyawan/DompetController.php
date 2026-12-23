<?php

namespace App\Http\Controllers\Karyawan;

use App\Http\Controllers\Controller;
use App\Http\Requests\DompetRequest;
use App\Services\DompetService;
use Illuminate\Http\Response;

class DompetController extends Controller
{
    public function __invoke(DompetRequest $request, DompetService $dompet): Response
    {
        [$awal, $akhir] = $request->periode();
        $saldo = $dompet->satu($request->user('karyawan'), $awal, $akhir);

        return response()->view('karyawan.dompet', compact('awal', 'akhir', 'saldo') + [
            'rp' => static fn (int $n) => 'Rp'.number_format($n, 0, ',', '.'),
        ])->header('Cache-Control', 'private, no-store');
    }
}
