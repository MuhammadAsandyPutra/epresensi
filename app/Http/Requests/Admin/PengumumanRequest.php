<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class PengumumanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('user')?->penerimaInfo() === true;
    }

    public function rules(): array
    {
        $waktu = ['bail', 'nullable', 'string', 'date_format:Y-m-d\TH:i', 'after_or_equal:1000-01-01T00:00'];

        return [
            'judul' => ['bail', 'required', 'string', 'max:120'],
            'pesan' => ['bail', 'required', 'string', 'max:2000'],
            'mulai_pada' => $waktu,
            'selesai_pada' => $waktu,
        ];
    }

    public function messages(): array
    {
        return [
            '*.date_format' => 'Masukkan tanggal dan jam yang valid dalam WITA.',
            '*.after_or_equal' => 'Tahun harus terdiri dari empat angka dan minimal 1000.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || ! $this->filled('selesai_pada')) {
                return;
            }

            $akhir = Carbon::parse($this->input('selesai_pada'));
            if ($akhir->lte(now())) {
                $validator->errors()->add('selesai_pada', 'Waktu selesai harus setelah waktu saat ini.');
            } elseif ($this->filled('mulai_pada') && $akhir->lte(Carbon::parse($this->input('mulai_pada')))) {
                $validator->errors()->add('selesai_pada', 'Waktu selesai harus setelah waktu mulai.');
            }
        }];
    }

    public function dataPengumuman(): array
    {
        $data = $this->validated();

        return [
            'judul' => $data['judul'],
            'pesan' => $data['pesan'],
            'mulai_pada' => $data['mulai_pada'] ?? now()->startOfMinute(),
            'selesai_pada' => $data['selesai_pada'] ?? null,
        ];
    }
}
