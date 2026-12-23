<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Perayaan tahunan. Gunakan tahun kabisat hanya untuk memvalidasi 29 Februari. */
final class HariBulan implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^([0-9]{2})-([0-9]{2})$/D', $value, $bagian)
            || ! checkdate((int) $bagian[2], (int) $bagian[1], 2000)) {
            $fail('Masukkan tanggal dan bulan yang valid dalam format DD-MM, misalnya 17-08.');
        }
    }
}
