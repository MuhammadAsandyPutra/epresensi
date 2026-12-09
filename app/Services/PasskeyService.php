<?php

namespace App\Services;

use App\Models\Karyawan;
use App\Support\WebAuthn\Base64Url;
use App\Support\WebAuthn\GalatWebAuthn;
use App\Support\WebAuthn\Verifikator;

/** Penghubung antara controller, sesi (challenge sekali pakai), konfigurasi domain, dan Verifikator. */
class PasskeyService
{
    private const KUNCI_SESI = 'passkey.challenge';

    public function rpId(): string
    {
        $rp = config('presensi.keamanan.webauthn.rp_id') ?: parse_url((string) config('app.url'), PHP_URL_HOST);

        return strtolower((string) $rp);
    }

    /** Origin yang sah. Dibaca dari APP_URL (bukan header Host) agar tidak bisa dipalsukan penyerang. */
    public function origin(): string
    {
        $url = parse_url((string) config('app.url'));
        $https = config('app.env') === 'production' || ($url['scheme'] ?? 'http') === 'https';

        return ($https ? 'https' : 'http').'://'.($url['host'] ?? '').(isset($url['port']) ? ':'.$url['port'] : '');
    }

    public function verifikator(): Verifikator
    {
        return new Verifikator($this->rpId(), $this->origin());
    }

    /** Membuat challenge acak, menyimpannya di sesi (berlaku sekali, dengan batas waktu), dan mengembalikannya (base64url). */
    public function buatChallenge(string $jenis, ?string $nik = null): string
    {
        $challenge = random_bytes(32);
        session()->put(self::KUNCI_SESI, [
            'jenis' => $jenis,
            'nik' => $nik,
            'nilai' => Base64Url::encode($challenge),
            'kedaluwarsa' => now()->addSeconds((int) config('presensi.keamanan.webauthn.challenge_detik'))->getTimestamp(),
        ]);

        return Base64Url::encode($challenge);
    }

    /** Mengambil dan MENGHAPUS challenge (tidak bisa dipakai ulang). @return string challenge mentah */
    public function ambilChallenge(string $jenis, ?string $nik = null): string
    {
        $simpan = session()->pull(self::KUNCI_SESI);

        if (! is_array($simpan) || ($simpan['jenis'] ?? null) !== $jenis || ($simpan['nik'] ?? null) !== $nik
            || ($simpan['kedaluwarsa'] ?? 0) < now()->getTimestamp()) {
            throw new GalatWebAuthn('Challenge tidak ada atau kedaluwarsa.');
        }

        return Base64Url::decode($simpan['nilai']);
    }

    public function opsiDaftar(Karyawan $karyawan): array
    {
        return [
            'challenge' => $this->buatChallenge('daftar', $karyawan->nik),
            'rp' => ['name' => (string) config('app.name'), 'id' => $this->rpId()],
            'user' => [
                'id' => Base64Url::encode($karyawan->nik),
                'name' => $karyawan->nik,
                'displayName' => $karyawan->nama_lengkap,
            ],
            'pubKeyCredParams' => [['type' => 'public-key', 'alg' => Verifikator::ALG_ES256], ['type' => 'public-key', 'alg' => Verifikator::ALG_RS256]],
            // Hanya autentikator bawaan perangkat (Face ID, sidik jari, Windows Hello); wajib verifikasi biometrik/PIN.
            'authenticatorSelection' => [
                'authenticatorAttachment' => 'platform',
                'residentKey' => 'required',
                'requireResidentKey' => true,
                'userVerification' => 'required',
            ],
            'attestation' => 'none',
            'timeout' => 60000,
            'excludeCredentials' => $karyawan->passkeys()->pluck('credential_id')
                ->map(fn ($id) => ['type' => 'public-key', 'id' => $id])->values()->all(),
        ];
    }

    public function opsiLogin(): array
    {
        return [
            'challenge' => $this->buatChallenge('masuk'),
            'rpId' => $this->rpId(),
            'timeout' => 60000,
            'userVerification' => 'required',
            'allowCredentials' => [], // kredensial dipilih perangkat (resident key), karyawan tidak perlu mengetik NIK
        ];
    }
}
