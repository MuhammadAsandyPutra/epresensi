<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Karyawan yang masih memakai kata sandi bawaan (dari HR/Admin) hanya boleh membuka Profil dan keluar,
 * sampai ia menggantinya sendiri. Dimatikan dengan PAKSA_GANTI_SANDI=false (lalu hanya berupa popup pengingat).
 */
class WajibGantiSandi
{
    public function handle(Request $request, Closure $next): Response
    {
        $karyawan = Auth::guard('karyawan')->user();

        if (! config('presensi.keamanan.paksa_ganti_sandi') || ! $karyawan?->sandiBelumDiganti()
            || $request->routeIs('profil.edit', 'profil.update', 'logout')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['pesan' => 'Ganti kata sandi bawaan Anda terlebih dahulu di menu Profil.'], 423);
        }

        return redirect()->route('profil.edit')->with('wajib_ganti_sandi', true);
    }
}
