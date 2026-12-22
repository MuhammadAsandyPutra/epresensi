<?php

namespace App\Http\Requests\Admin;

use App\Enums\JenisPengajuan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CutiKaryawanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('user')?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'nik' => ['required', 'string', 'max:20', Rule::exists('karyawan', 'nik')->where('aktif', true)],
            'jenis' => ['required', 'integer', Rule::in([
                JenisPengajuan::Cuti->value, JenisPengajuan::Menikah->value,
                JenisPengajuan::Melahirkan->value, JenisPengajuan::PerpanjanganMelahirkan->value,
            ])],
            'tgl_izin' => ['required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01'],
            'tgl_selesai' => ['exclude_if:jenis,'.JenisPengajuan::Melahirkan->value, 'nullable', 'date_format:Y-m-d', 'after_or_equal:tgl_izin'],
            'keterangan' => ['required', 'string', 'min:5', 'max:450'],
            'lampiran' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.config('presensi.izin.lampiran_maks_kb')],
        ];
    }

    public function attributes(): array
    {
        return ['nik' => 'karyawan', 'tgl_izin' => 'tanggal mulai', 'tgl_selesai' => 'tanggal selesai', 'jenis' => 'jenis cuti'];
    }
}
