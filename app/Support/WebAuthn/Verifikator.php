<?php

namespace App\Support\WebAuthn;

/**
 * Verifikasi WebAuthn (passkey) sisi server, tanpa dependensi luar.
 *
 * Cakupan sengaja sempit: autentikator platform (Face ID, sidik jari, Windows Hello, Android),
 * attestation "none", algoritma ES256 (-7) dan RS256 (-257). Pemeriksaan yang dilakukan:
 * tipe + challenge + origin, hash RP ID, flag User Present dan User Verified, tanda tangan,
 * dan penghitung tanda tangan (deteksi kredensial yang digandakan).
 * Semua kegagalan melempar GalatWebAuthn (fail-closed).
 */
final class Verifikator
{
    public const ALG_ES256 = -7;

    public const ALG_RS256 = -257;

    private const FLAG_UP = 0x01;

    private const FLAG_UV = 0x04;

    private const FLAG_AT = 0x40;

    /** @param string $rpId domain tanpa skema/port, mis. presensi.contoh.co.id; $origin mis. https://presensi.contoh.co.id */
    public function __construct(private string $rpId, private string $origin)
    {
        if ($rpId === '' || $origin === '') {
            throw new GalatWebAuthn('RP ID/origin belum dikonfigurasi.');
        }
    }

    /**
     * @return array{credential_id: string, public_key_pem: string, alg: int, sign_count: int} credential_id berupa byte mentah
     */
    public function verifikasiPendaftaran(string $clientDataJson, string $attestationObject, string $challenge): array
    {
        $this->periksaClientData($clientDataJson, 'webauthn.create', $challenge);

        [$objek] = Cbor::decode($attestationObject);
        if (! is_array($objek) || ! isset($objek['authData']) || ! is_string($objek['authData'])) {
            throw new GalatWebAuthn('attestationObject tidak valid.');
        }
        $authData = $objek['authData'];

        $flag = $this->periksaAuthData($authData);
        if (! ($flag & self::FLAG_AT)) {
            throw new GalatWebAuthn('Data kredensial tidak ada.');
        }
        if (strlen($authData) < 55) {
            throw new GalatWebAuthn('authData terlalu pendek.');
        }

        $panjangId = unpack('n', substr($authData, 53, 2))[1];
        if ($panjangId < 16 || $panjangId > 300 || strlen($authData) < 55 + $panjangId) {
            throw new GalatWebAuthn('ID kredensial tidak valid.');
        }
        $idKredensial = substr($authData, 55, $panjangId);
        [$kunci] = Cbor::decode($authData, 55 + $panjangId);
        if (! is_array($kunci)) {
            throw new GalatWebAuthn('Kunci publik tidak valid.');
        }

        [$pem, $alg] = $this->kunciCoseKePem($kunci);

        return [
            'credential_id' => $idKredensial,
            'public_key_pem' => $pem,
            'alg' => $alg,
            'sign_count' => unpack('N', substr($authData, 33, 4))[1],
        ];
    }

    /** @return int penghitung tanda tangan baru yang harus disimpan */
    public function verifikasiAssertion(
        string $clientDataJson,
        string $authData,
        string $tandaTangan,
        string $challenge,
        string $kunciPublikPem,
        int $alg,
        int $signCountTersimpan,
    ): int {
        $this->periksaClientData($clientDataJson, 'webauthn.get', $challenge);
        $this->periksaAuthData($authData);

        $data = $authData.hash('sha256', $clientDataJson, true);
        $kunci = openssl_pkey_get_public($kunciPublikPem);
        if ($kunci === false) {
            throw new GalatWebAuthn('Kunci publik tersimpan rusak.');
        }
        $detail = openssl_pkey_get_details($kunci);
        $cocok = ($alg === self::ALG_ES256 && ($detail['type'] ?? null) === OPENSSL_KEYTYPE_EC)
            || ($alg === self::ALG_RS256 && ($detail['type'] ?? null) === OPENSSL_KEYTYPE_RSA);
        if (! $cocok || openssl_verify($data, $tandaTangan, $kunci, OPENSSL_ALGO_SHA256) !== 1) {
            throw new GalatWebAuthn('Tanda tangan tidak valid.');
        }

        $signCount = unpack('N', substr($authData, 33, 4))[1];
        // Penghitung yang tidak naik menandakan kredensial mungkin digandakan. (0 dan 0 = autentikator tanpa penghitung.)
        if (($signCount !== 0 || $signCountTersimpan !== 0) && $signCount <= $signCountTersimpan) {
            throw new GalatWebAuthn('Penghitung tanda tangan mundur (kemungkinan kredensial digandakan).');
        }

        return $signCount;
    }

    private function periksaClientData(string $json, string $tipe, string $challenge): void
    {
        $data = json_decode($json, true);
        if (! is_array($data) || ($data['type'] ?? null) !== $tipe) {
            throw new GalatWebAuthn('Tipe clientData salah.');
        }
        if (! is_string($data['challenge'] ?? null) || ! hash_equals(Base64Url::encode($challenge), $data['challenge'])) {
            throw new GalatWebAuthn('Challenge tidak cocok.');
        }
        if (! is_string($data['origin'] ?? null) || ! hash_equals($this->origin, $data['origin'])) {
            throw new GalatWebAuthn('Origin tidak cocok.');
        }
        if (($data['crossOrigin'] ?? false) === true) {
            throw new GalatWebAuthn('Permintaan lintas-origin ditolak.');
        }
    }

    /** @return int byte flag */
    private function periksaAuthData(string $authData): int
    {
        if (strlen($authData) < 37) {
            throw new GalatWebAuthn('authData terlalu pendek.');
        }
        if (! hash_equals(hash('sha256', $this->rpId, true), substr($authData, 0, 32))) {
            throw new GalatWebAuthn('RP ID tidak cocok.');
        }
        $flag = ord($authData[32]);
        if (! ($flag & self::FLAG_UP) || ! ($flag & self::FLAG_UV)) {
            throw new GalatWebAuthn('Verifikasi pengguna (biometrik/PIN perangkat) tidak dilakukan.');
        }

        return $flag;
    }

    /** @return array{0: string, 1: int} PEM kunci publik dan algoritmanya */
    private function kunciCoseKePem(array $k): array
    {
        $alg = $k[3] ?? null;

        if ($alg === self::ALG_ES256 && ($k[1] ?? null) === 2 && ($k[-1] ?? null) === 1) {
            $x = $k[-2] ?? null;
            $y = $k[-3] ?? null;
            if (! is_string($x) || ! is_string($y) || strlen($x) !== 32 || strlen($y) !== 32) {
                throw new GalatWebAuthn('Kunci EC tidak valid.');
            }
            $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200')."\x04".$x.$y;

            return [self::pem($der), self::ALG_ES256];
        }

        if ($alg === self::ALG_RS256 && ($k[1] ?? null) === 3) {
            $n = $k[-1] ?? null;
            $e = $k[-2] ?? null;
            if (! is_string($n) || ! is_string($e) || strlen(ltrim($n, "\0")) < 256 || strlen($e) < 1 || strlen($e) > 8) {
                throw new GalatWebAuthn('Kunci RSA tidak valid (minimal 2048 bit).');
            }
            $rsa = self::der(0x30, self::derInt($n).self::derInt($e));
            $algoritma = self::der(0x30, hex2bin('06092a864886f70d010101').hex2bin('0500'));
            $der = self::der(0x30, $algoritma.self::der(0x03, "\0".$rsa));

            return [self::pem($der), self::ALG_RS256];
        }

        throw new GalatWebAuthn('Algoritma kunci tidak didukung.');
    }

    private static function pem(string $der): string
    {
        return "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END PUBLIC KEY-----\n";
    }

    private static function der(int $tag, string $isi): string
    {
        $panjang = strlen($isi);
        $kodePanjang = $panjang < 128 ? chr($panjang) : chr(0x80 | strlen(ltrim(pack('N', $panjang), "\0"))).ltrim(pack('N', $panjang), "\0");

        return chr($tag).$kodePanjang.$isi;
    }

    private static function derInt(string $byte): string
    {
        $byte = ltrim($byte, "\0");
        if ($byte === '' || ord($byte[0]) >= 0x80) {
            $byte = "\0".$byte;
        }

        return self::der(0x02, $byte);
    }
}
