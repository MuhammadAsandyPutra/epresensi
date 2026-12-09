<?php

namespace App\Support\WebAuthn;

/** Base64url tanpa padding (format yang dipakai WebAuthn di browser). */
final class Base64Url
{
    public static function encode(string $biner): string
    {
        return rtrim(strtr(base64_encode($biner), '+/', '-_'), '=');
    }

    public static function decode(string $teks): string
    {
        if ($teks === '' || ! preg_match('/^[A-Za-z0-9_-]+$/', $teks)) {
            throw new GalatWebAuthn('Base64url tidak valid.');
        }
        $biner = base64_decode(strtr($teks, '-_', '+/').str_repeat('=', (4 - strlen($teks) % 4) % 4), true);
        if ($biner === false) {
            throw new GalatWebAuthn('Base64url tidak valid.');
        }

        return $biner;
    }
}
