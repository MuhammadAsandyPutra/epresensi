<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class KaryawanLoginController extends Controller
{
    public function form(): View
    {
        return view('auth.login-karyawan');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nik' => ['required', 'string', 'max:40'],
            'password' => ['required', 'string'],
        ]);

        $nik = Karyawan::nikUntukLogin($data['nik']);
        if (Auth::guard('karyawan')->attempt([
            'nik' => $nik ?? $data['nik'],
            'password' => $data['password'],
            'aktif' => true,
        ], $request->boolean('ingat'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        return back()->withInput($request->only('nik'))
            ->with('galat', 'NIK, username, atau kata sandi salah, atau akun Anda tidak aktif.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('karyawan')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
