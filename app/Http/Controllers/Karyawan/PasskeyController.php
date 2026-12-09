<?php

namespace App\Http\Controllers\Karyawan;

use App\Http\Controllers\Controller;
use App\Models\PasskeyKaryawan;
use App\Services\PasskeyService;
use App\Support\WebAuthn\Base64Url;
use App\Support\WebAuthn\GalatWebAuthn;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/** Mendaftarkan dan mencabut biometrik (Face ID / sidik jari) milik karyawan yang sedang masuk. */
class PasskeyController extends Controller
{
    /** Langkah 1: minta kata sandi (konfirmasi ulang), lalu beri opsi pendaftaran ke browser. */
    public function opsi(Request $request, PasskeyService $passkey): JsonResponse
    {
        $request->validate(['password' => ['required', 'string', 'current_password:karyawan']], [], ['password' => 'kata sandi']);

        $karyawan = Auth::guard('karyawan')->user();
        if ($karyawan->passkeys()->count() >= (int) config('presensi.keamanan.webauthn.maks_perangkat')) {
            return response()->json(['pesan' => 'Jumlah perangkat biometrik sudah mencapai batas. Hapus salah satu dulu.'], 422);
        }

        return response()->json(['publicKey' => $passkey->opsiDaftar($karyawan)]);
    }

    /** Langkah 2: verifikasi hasil dari perangkat lalu simpan kunci publiknya. */
    public function simpan(Request $request, PasskeyService $passkey): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['nullable', 'string', 'max:60'],
            'transports' => ['nullable', 'array', 'max:6'],
            'transports.*' => ['string', 'in:internal,hybrid,usb,nfc,ble,smart-card'],
            'response.clientDataJSON' => ['required', 'string', 'max:4000', 'regex:/^[A-Za-z0-9_-]+$/'],
            'response.attestationObject' => ['required', 'string', 'max:8000', 'regex:/^[A-Za-z0-9_-]+$/'],
        ]);

        $karyawan = Auth::guard('karyawan')->user();

        try {
            $challenge = $passkey->ambilChallenge('daftar', $karyawan->nik);
            $hasil = $passkey->verifikator()->verifikasiPendaftaran(
                Base64Url::decode($data['response']['clientDataJSON']),
                Base64Url::decode($data['response']['attestationObject']),
                $challenge,
            );
        } catch (GalatWebAuthn $e) {
            Log::warning('Pendaftaran biometrik ditolak', ['nik' => $karyawan->nik, 'alasan' => $e->getMessage()]);

            return response()->json(['pesan' => 'Biometrik tidak dapat didaftarkan. Coba lagi.'], 422);
        }

        if ($karyawan->passkeys()->count() >= (int) config('presensi.keamanan.webauthn.maks_perangkat')) {
            return response()->json(['pesan' => 'Jumlah perangkat biometrik sudah mencapai batas.'], 422);
        }

        try {
            PasskeyKaryawan::query()->create([
                'nik' => $karyawan->nik,
                'credential_id' => Base64Url::encode($hasil['credential_id']),
                'public_key' => $hasil['public_key_pem'],
                'alg' => $hasil['alg'],
                'sign_count' => $hasil['sign_count'],
                'nama' => trim((string) ($data['nama'] ?? '')) ?: 'Perangkat '.($karyawan->passkeys()->count() + 1),
                'transports' => $data['transports'] ?? null,
                'created_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['pesan' => 'Perangkat ini sudah terdaftar.'], 422);
        }

        Log::info('Biometrik didaftarkan', ['nik' => $karyawan->nik, 'ip' => $request->ip()]);
        session()->flash('sukses', 'Biometrik aktif. Mulai sekarang Anda bisa masuk dengan Face ID/sidik jari.');

        return response()->json(['redirect' => route('profil.edit').'#biometrik']);
    }

    public function hapus(int $passkey): RedirectResponse
    {
        $karyawan = Auth::guard('karyawan')->user();
        $karyawan->passkeys()->whereKey($passkey)->firstOrFail()->delete();
        Log::info('Biometrik dihapus', ['nik' => $karyawan->nik]);

        return back()->with('sukses', 'Perangkat biometrik dihapus.');
    }

    /** "Nanti saja" pada popup pengingat: tidak ditampilkan lagi sampai karyawan keluar dari akun. */
    public function tunda(Request $request): JsonResponse
    {
        $jenis = $request->validate(['jenis' => ['required', 'in:sandi,biometrik']])['jenis'];
        if ($jenis === 'sandi' && config('presensi.keamanan.paksa_ganti_sandi')) {
            return response()->json(['pesan' => 'Kata sandi bawaan wajib diganti.'], 422);
        }
        session()->put("keamanan.tunda.{$jenis}", true);

        return response()->json(['ok' => true]);
    }
}
