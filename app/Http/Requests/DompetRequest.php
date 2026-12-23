<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class DompetRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = ['bulan' => ['bail', 'sometimes', 'string', 'date_format:Y-m', function ($key, $value, $fail) {
            if ($value < '1000-01' || $value > now()->format('Y-m')) {
                $fail('Pilih bulan yang sudah berlangsung.');
            }
        }]];
        if ($this->routeIs('panel.dompet.*')) {
            $rules += [
                'grup' => ['sometimes', Rule::in(['karyawan', 'cabang', 'departemen'])],
                'status' => ['sometimes', Rule::in(['aktif', 'nonaktif', 'semua'])],
                'cari' => ['nullable', 'string', 'max:100'],
                'cabang' => ['nullable', 'string', 'max:10', Rule::exists('cabang', 'kode_cabang')],
                'departemen' => ['nullable', 'string', 'max:10', Rule::exists('departemen', 'kode_dept')],
            ];
        }
        if ($this->routeIs('panel.dompet.ekspor')) {
            $rules['nik'] = ['sometimes', 'string', 'max:20', Rule::exists('karyawan', 'nik')];
        }

        return $rules;
    }

    public function periode(): array
    {
        $awal = Carbon::createFromFormat('!Y-m', $this->validated('bulan') ?? now()->format('Y-m'));

        return [$awal, $awal->copy()->endOfMonth()->min(now())->startOfDay()];
    }
}
