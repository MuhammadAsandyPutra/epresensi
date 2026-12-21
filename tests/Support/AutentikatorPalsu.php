<?php

namespace Tests\Support;

use App\Support\WebAuthn\Base64Url;

/** Meniru autentikator platform (kunci P-256 asli + tanda tangan asli) untuk menguji verifikasi WebAuthn. */
class AutentikatorPalsu
{
    public string $idKredensial;

    private $kunci;

    public int $signCount = 0;

    public function __construct(private string $rpId = 'localhost', private string $origin = 'http://localhost', private bool $rsa = false)
    {
        $this->idKredensial = random_bytes(32);
        $this->kunci = $rsa
            ? openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA])
            : openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    }

    /** @return array{clientDataJSON: string, attestationObject: string} (base64url, seperti kiriman browser) */
    public function daftar(string $challenge, array $ubah = []): array
    {
        $detail = openssl_pkey_get_details($this->kunci);
        $cose = $this->rsa
            ? self::map([1 => self::int(3), 3 => self::int(-257), -1 => self::bytes($detail['rsa']['n']), -2 => self::bytes($detail['rsa']['e'])])
            : self::kunciCoseP256($detail['ec']['x'], $detail['ec']['y']);
        $flag = $ubah['flag'] ?? 0x45; // UP + UV + AT
        $authData = hash('sha256', $ubah['rpId'] ?? $this->rpId, true).chr($flag).pack('N', $this->signCount)
            .str_repeat("\0", 16).pack('n', strlen($this->idKredensial)).$this->idKredensial.$cose;

        $objek = self::mapTeks(['fmt' => self::teks('none'), 'attStmt' => "\xA0", 'authData' => self::bytes($authData)]);

        return [
            'clientDataJSON' => Base64Url::encode($this->clientData('webauthn.create', $challenge, $ubah)),
            'attestationObject' => Base64Url::encode($objek),
        ];
    }

    /** @return array{clientDataJSON: string, authenticatorData: string, signature: string, userHandle: string} */
    public function masuk(string $challenge, string $userHandle, array $ubah = []): array
    {
        $this->signCount = $ubah['signCount'] ?? $this->signCount + 1;
        $clientData = $this->clientData('webauthn.get', $challenge, $ubah);
        $authData = hash('sha256', $ubah['rpId'] ?? $this->rpId, true).chr($ubah['flag'] ?? 0x05).pack('N', $this->signCount);
        openssl_sign($authData.hash('sha256', $clientData, true), $tandaTangan, $this->kunci, OPENSSL_ALGO_SHA256);
        if (! empty($ubah['rusakkanTandaTangan'])) {
            $tandaTangan[strlen($tandaTangan) - 1] = chr(ord($tandaTangan[strlen($tandaTangan) - 1]) ^ 1);
        }

        return [
            'clientDataJSON' => Base64Url::encode($clientData),
            'authenticatorData' => Base64Url::encode($authData),
            'signature' => Base64Url::encode($tandaTangan),
            'userHandle' => Base64Url::encode($userHandle),
        ];
    }

    private function clientData(string $tipe, string $challenge, array $ubah): string
    {
        return json_encode([
            'type' => $ubah['tipe'] ?? $tipe,
            'challenge' => Base64Url::encode($ubah['challenge'] ?? $challenge),
            'origin' => $ubah['origin'] ?? $this->origin,
            'crossOrigin' => false,
        ]);
    }

    public static function kunciCoseP256(string $x, string $y): string
    {
        // OpenSSL dapat menghilangkan byte nol di awal. COSE P-256 memerlukan 32 byte per koordinat.
        return self::map([
            1 => self::int(2),
            3 => self::int(-7),
            -1 => self::int(1),
            -2 => self::bytes(str_pad($x, 32, "\0", STR_PAD_LEFT)),
            -3 => self::bytes(str_pad($y, 32, "\0", STR_PAD_LEFT)),
        ]);
    }

    // ---- pembuat CBOR minimal
    private static function kepala(int $jenis, int $n): string
    {
        return match (true) {
            $n < 24 => chr(($jenis << 5) | $n),
            $n < 256 => chr(($jenis << 5) | 24).chr($n),
            default => chr(($jenis << 5) | 25).pack('n', $n),
        };
    }

    private static function int(int $n): string
    {
        return $n >= 0 ? self::kepala(0, $n) : self::kepala(1, -1 - $n);
    }

    private static function bytes(string $s): string
    {
        return self::kepala(2, strlen($s)).$s;
    }

    private static function teks(string $s): string
    {
        return self::kepala(3, strlen($s)).$s;
    }

    private static function map(array $isi): string
    {
        $hasil = self::kepala(5, count($isi));
        foreach ($isi as $k => $v) {
            $hasil .= self::int($k).$v;
        }

        return $hasil;
    }

    private static function mapTeks(array $isi): string
    {
        $hasil = self::kepala(5, count($isi));
        foreach ($isi as $k => $v) {
            $hasil .= self::teks($k).$v;
        }

        return $hasil;
    }
}
