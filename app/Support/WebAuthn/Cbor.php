<?php

namespace App\Support\WebAuthn;

/**
 * Pembaca CBOR minimal, khusus untuk attestationObject dan kunci COSE WebAuthn.
 * Hanya mendukung: bilangan bulat, byte string, teks, array, map, true/false/null.
 * Panjang tak-terbatas (indefinite), tag, dan float DITOLAK (fail-closed).
 */
final class Cbor
{
    private const KEDALAMAN_MAKS = 6;

    /** @return array{0: mixed, 1: int} nilai dan posisi byte sesudahnya */
    public static function decode(string $data, int $posisi = 0, int $kedalaman = 0): array
    {
        if ($kedalaman > self::KEDALAMAN_MAKS) {
            throw new GalatWebAuthn('CBOR terlalu dalam.');
        }
        if ($posisi >= strlen($data)) {
            throw new GalatWebAuthn('CBOR terpotong.');
        }

        $awal = ord($data[$posisi++]);
        $jenis = $awal >> 5;
        $info = $awal & 0x1F;

        if ($jenis === 7) {
            return match ($info) {
                20 => [false, $posisi],
                21 => [true, $posisi],
                22 => [null, $posisi],
                default => throw new GalatWebAuthn('Tipe sederhana CBOR tidak didukung.'),
            };
        }
        if ($jenis === 6) {
            throw new GalatWebAuthn('Tag CBOR tidak didukung.');
        }

        $nilai = self::bacaPanjang($data, $posisi, $info);

        switch ($jenis) {
            case 0:
                return [$nilai, $posisi];
            case 1:
                return [-1 - $nilai, $posisi];
            case 2:
            case 3:
                if ($nilai > strlen($data) - $posisi) {
                    throw new GalatWebAuthn('CBOR terpotong.');
                }

                return [substr($data, $posisi, $nilai), $posisi + $nilai];
            case 4:
            case 5:
                if ($nilai > strlen($data) - $posisi) { // setiap elemen minimal 1 byte
                    throw new GalatWebAuthn('CBOR terpotong.');
                }
                $hasil = [];
                for ($i = 0; $i < $nilai; $i++) {
                    [$k, $posisi] = $jenis === 5 ? self::decode($data, $posisi, $kedalaman + 1) : [$i, $posisi];
                    if ($jenis === 5 && ! is_int($k) && ! is_string($k)) {
                        throw new GalatWebAuthn('Kunci map CBOR tidak didukung.');
                    }
                    [$v, $posisi] = self::decode($data, $posisi, $kedalaman + 1);
                    $hasil[$k] = $v;
                }

                return [$hasil, $posisi];
        }

        throw new GalatWebAuthn('Tipe CBOR tidak didukung.');
    }

    private static function bacaPanjang(string $data, int &$posisi, int $info): int
    {
        if ($info < 24) {
            return $info;
        }
        $ukuran = match ($info) {
            24 => 1, 25 => 2, 26 => 4, 27 => 8,
            default => throw new GalatWebAuthn('Panjang CBOR tak-terbatas tidak didukung.'),
        };
        if ($posisi + $ukuran > strlen($data)) {
            throw new GalatWebAuthn('CBOR terpotong.');
        }
        $mentah = substr($data, $posisi, $ukuran);
        $posisi += $ukuran;
        $nilai = match ($ukuran) {
            1 => ord($mentah),
            2 => unpack('n', $mentah)[1],
            4 => unpack('N', $mentah)[1],
            8 => unpack('J', $mentah)[1],
        };
        if ($nilai < 0) {
            throw new GalatWebAuthn('Bilangan CBOR terlalu besar.');
        }

        return $nilai;
    }
}
