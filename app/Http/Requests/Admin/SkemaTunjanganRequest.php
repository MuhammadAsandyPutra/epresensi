<?php

namespace App\Http\Requests\Admin;

use App\Enums\JenisSkema;
use App\Models\SkemaTunjangan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SkemaTunjanganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dibatasi di route (role:hr)
    }

    /** Terima penulisan rupiah bertitik, misalnya 3.750.000. */
    protected function prepareForValidation(): void
    {
        foreach (['tambahan', 'bulanan'] as $kolom) {
            $nilai = $this->input($kolom);
            if (is_string($nilai) && preg_match('/^\d{1,3}(\.\d{3})+$/', trim($nilai))) {
                $this->merge([$kolom => str_replace('.', '', trim($nilai))]);
            }
        }
    }

    public function rules(): array
    {
        $awal = now()->startOfMonth()->subYear()->format('Y-m');
        $akhir = now()->startOfMonth()->addYear()->format('Y-m');

        return [
            'jenis' => ['required', Rule::enum(JenisSkema::class)],
            'berlaku_mulai' => ['bail', 'required', 'string', 'date_format:Y-m', function ($key, $value, $fail) use ($awal, $akhir) {
                if ($value < $awal || $value > $akhir) {
                    $fail('Pilih bulan paling jauh satu tahun sebelum atau sesudah bulan ini.');
                }
            }],
            'tambahan' => ['exclude_unless:jenis,harian', 'nullable', 'integer', 'between:0,'.SkemaTunjangan::MAKS_NOMINAL],
            'bulanan' => ['exclude_unless:jenis,bulanan', 'required', 'integer', 'between:1,'.SkemaTunjangan::MAKS_NOMINAL],
        ];
    }

    public function attributes(): array
    {
        return ['jenis' => 'skema', 'berlaku_mulai' => 'bulan mulai berlaku', 'tambahan' => 'tambahan per bulan', 'bulanan' => 'nominal per bulan'];
    }

    public function nominal(): int
    {
        return (int) ($this->validated('bulanan') ?? $this->validated('tambahan') ?? 0);
    }
}
