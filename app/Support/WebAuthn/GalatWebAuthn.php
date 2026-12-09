<?php

namespace App\Support\WebAuthn;

use RuntimeException;

/** Verifikasi WebAuthn gagal. Pesan untuk log internal, jangan ditampilkan apa adanya ke pengguna. */
class GalatWebAuthn extends RuntimeException
{
}
