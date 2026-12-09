<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PasskeyKaryawan;
use App\Services\PasskeyService;
use App\Support\WebAuthn\Base64Url;
use App\Support\WebAuthn\GalatWebAuthn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/** Masuk portal karyawan dengan biometrik (tanpa mengetik NIK dan kata sandi). */
class PasskeyLoginController extends Controller
{
    public function opsi(PasskeyService $passkey): JsonResponse
    {
        return response()->json(['publicKey' => $passkey->opsiLogin()]);
    }

    public function masuk(Request $request, PasskeyService $passkey): JsonResponse
    {
        $gagal = fn () => response()->json(['pesan' => 'Biometrik tidak dikenali. Masuklah dengan NIK dan kata sandi.'], 422);

        $data = $request->validate([
            'id' => ['required', 'string', 'max:400', 'regex:/^[A-Za-z0-9_-]+$/'],
            'response.clientDataJSON' => ['required', 'string', 'max:4000', 'regex:/^[A-Za-z0-9_-]+$/'],
            'response.authenticatorData' => ['required', 'string', 'max:2000', 'regex:/^[A-Za-z0-9_-]+$/'],
            'response.signature' => ['required', 'string', 'max:1000', 'regex:/^[A-Za-z0-9_-]+$/'],
            'response.userHandle' => ['nullable', 'string', 'max:200', 'regex:/^[A-Za-z0-9_-]*$/'],
        ]);

        try {
            $challenge = $passkey->ambilChallenge('masuk');

            $kredensial = PasskeyKaryawan::query()->where('credential_id', $data['id'])->first();
            $karyawan = $kredensial?->karyawan;
            if (! $kredensial || ! $karyawan || ! $karyawan->aktif) {
                throw new GalatWebAuthn('Kredensial tidak dikenal atau akun tidak aktif.');
            }

            $r = $data['response'];
            if (($r['userHandle'] ?? '') !== '' && ! hash_equals($karyawan->nik, Base64Url::decode($r['userHandle']))) {
                throw new GalatWebAuthn('userHandle tidak cocok dengan pemilik kredensial.');
            }

            $signCount = $passkey->verifikator()->verifikasiAssertion(
                Base64Url::decode($r['clientDataJSON']),
                Base64Url::decode($r['authenticatorData']),
                Base64Url::decode($r['signature']),
                $challenge,
                $kredensial->public_key,
                $kredensial->alg,
                $kredensial->sign_count,
            );
        } catch (GalatWebAuthn $e) {
            Log::warning('Login biometrik ditolak', ['alasan' => $e->getMessage(), 'ip' => $request->ip()]);

            return $gagal();
        }

        $kredensial->update(['sign_count' => $signCount, 'terakhir_dipakai' => now()]);

        Auth::guard('karyawan')->login($karyawan);
        $request->session()->regenerate();
        Log::info('Login biometrik berhasil', ['nik' => $karyawan->nik, 'ip' => $request->ip()]);

        return response()->json(['redirect' => redirect()->intended(route('dashboard'))->getTargetUrl()]);
    }
}
