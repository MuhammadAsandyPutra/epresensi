<?php

namespace Tests\Unit;

use App\Support\WebAuthn\Base64Url;
use App\Support\WebAuthn\Cbor;
use App\Support\WebAuthn\GalatWebAuthn;
use App\Support\WebAuthn\Verifikator;
use PHPUnit\Framework\TestCase;
use Tests\Support\AutentikatorPalsu;

class WebAuthnTest extends TestCase
{
    private function daftar(AutentikatorPalsu $a, ?Verifikator $v = null, array $ubah = []): array
    {
        $v ??= new Verifikator('localhost', 'http://localhost');
        $challenge = random_bytes(32);
        $r = $a->daftar($challenge, $ubah);

        return $v->verifikasiPendaftaran(Base64Url::decode($r['clientDataJSON']), Base64Url::decode($r['attestationObject']), $challenge);
    }

    private function masuk(AutentikatorPalsu $a, array $kred, int $tersimpan, array $ubah = [], ?Verifikator $v = null): int
    {
        $v ??= new Verifikator('localhost', 'http://localhost');
        $challenge = random_bytes(32);
        $r = $a->masuk($challenge, 'U1', $ubah);

        return $v->verifikasiAssertion(
            Base64Url::decode($r['clientDataJSON']), Base64Url::decode($r['authenticatorData']), Base64Url::decode($r['signature']),
            $ubah['challengeServer'] ?? $challenge, $kred['public_key_pem'], $kred['alg'], $tersimpan,
        );
    }

    private function harusGagal(callable $f, string $pesan): void
    {
        try {
            $f();
        } catch (GalatWebAuthn) {
            $this->assertTrue(true);

            return;
        }
        $this->fail("Harus ditolak: {$pesan}");
    }

    public function test_pendaftaran_dan_login_sah(): void
    {
        $a = new AutentikatorPalsu;
        $kred = $this->daftar($a);

        $this->assertSame($a->idKredensial, $kred['credential_id']);
        $this->assertSame(-7, $kred['alg']);
        $this->assertSame(1, $this->masuk($a, $kred, 0));
        $this->assertSame(2, $this->masuk($a, $kred, 1));
    }

    public function test_koordinat_p256_mempertahankan_byte_nol_di_awal(): void
    {
        $x = str_repeat("\xA5", 31);
        $y = str_repeat("\x5A", 30);
        [$kunci] = Cbor::decode(AutentikatorPalsu::kunciCoseP256($x, $y));

        $this->assertSame("\0".$x, $kunci[-2]);
        $this->assertSame("\0\0".$y, $kunci[-3]);
    }

    public function test_rs256_windows_hello_sah(): void
    {
        $a = new AutentikatorPalsu('localhost', 'http://localhost', true);
        $kred = $this->daftar($a);

        $this->assertSame(-257, $kred['alg']);
        $this->assertSame(1, $this->masuk($a, $kred, 0));
        $this->harusGagal(fn () => $this->masuk($a, $kred, 1, ['rusakkanTandaTangan' => true]), 'rsa rusak');
    }

    public function test_tanda_tangan_rusak_ditolak(): void
    {
        $a = new AutentikatorPalsu;
        $kred = $this->daftar($a);
        $this->harusGagal(fn () => $this->masuk($a, $kred, 0, ['rusakkanTandaTangan' => true]), 'tanda tangan rusak');
    }

    public function test_kunci_milik_perangkat_lain_ditolak(): void
    {
        $kred = $this->daftar(new AutentikatorPalsu);
        $this->harusGagal(fn () => $this->masuk(new AutentikatorPalsu, $kred, 0), 'perangkat lain');
    }

    public function test_challenge_salah_ditolak_saat_login_dan_daftar(): void
    {
        $a = new AutentikatorPalsu;
        $this->harusGagal(fn () => $this->daftar($a, null, ['challenge' => random_bytes(32)]), 'challenge daftar');
        $kred = $this->daftar($a);
        $this->harusGagal(fn () => $this->masuk($a, $kred, 0, ['challenge' => random_bytes(32)]), 'challenge login');
    }

    public function test_origin_dan_rp_id_salah_ditolak(): void
    {
        $this->harusGagal(fn () => $this->daftar(new AutentikatorPalsu('localhost', 'https://situs-palsu.test')), 'origin');
        $this->harusGagal(fn () => $this->daftar(new AutentikatorPalsu('situs-palsu.test', 'http://localhost')), 'rp id');
    }

    public function test_tanpa_verifikasi_pengguna_ditolak(): void
    {
        $a = new AutentikatorPalsu;
        $this->harusGagal(fn () => $this->daftar($a, null, ['flag' => 0x41]), 'daftar tanpa UV');
        $kred = $this->daftar($a);
        $this->harusGagal(fn () => $this->masuk($a, $kred, 0, ['flag' => 0x01]), 'login tanpa UV');
    }

    public function test_tipe_clientdata_salah_ditolak(): void
    {
        $a = new AutentikatorPalsu;
        $kred = $this->daftar($a);
        $this->harusGagal(fn () => $this->masuk($a, $kred, 0, ['tipe' => 'webauthn.create']), 'tipe salah');
    }

    public function test_penghitung_mundur_ditolak_tetapi_nol_nol_boleh(): void
    {
        $a = new AutentikatorPalsu;
        $kred = $this->daftar($a);
        $this->harusGagal(fn () => $this->masuk($a, $kred, 10, ['signCount' => 5]), 'sign count mundur');
        $this->assertSame(0, $this->masuk($a, $kred, 0, ['signCount' => 0]));
    }

    public function test_cbor_menolak_masukan_berbahaya(): void
    {
        foreach (["\x5F\x41a\xFF", "\xBF\xFF", "\xC1\x01", "\xF9\x00\x00", "\x9B\xFF\xFF\xFF\xFF\xFF\xFF\xFF\xFF", "\x58\x10abc", "\x81"] as $buruk) {
            $this->harusGagal(fn () => Cbor::decode($buruk), bin2hex($buruk));
        }
        $this->assertSame([[1, -2, 'ab'], 6], Cbor::decode("\x83\x01\x21\x62ab"));
    }

    public function test_base64url_menolak_karakter_asing(): void
    {
        $this->harusGagal(fn () => Base64Url::decode('abc+/='), 'karakter standar');
        $this->assertSame("\xFB\xFF", Base64Url::decode('-_8'));
    }
}
