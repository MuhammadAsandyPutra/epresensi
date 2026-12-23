<?php

namespace App\Http\Requests\Admin;

use App\Models\Karyawan;
use App\Rules\HariBulan;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Dipakai untuk tambah (store) maupun ubah (update) karyawan. */
class KaryawanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dibatasi di route (auth:user + role)
    }

    protected function prepareForValidation(): void
    {
        $username = $this->input('username');
        if (is_string($username)) {
            $this->merge(['username' => strtolower($username)]);
        }
    }

    public function rules(): array
    {
        $edit = $this->route('karyawan');

        return [
            'nik' => $edit ? ['prohibited'] : ['bail', 'required', 'string', 'max:20', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('karyawan', 'nik'),
                function (string $attribute, string $nik, Closure $fail): void {
                    if (Karyawan::query()->where('username', strtolower($nik))->exists()) {
                        $fail('NIK ini sudah dipakai sebagai username karyawan.');
                    }
                },
            ],
            'username' => [
                'bail', 'nullable', 'string', 'max:40', 'regex:/^[a-z0-9._-]+$/',
                $edit ? Rule::unique('karyawan', 'username')->ignore($edit) : Rule::unique('karyawan', 'username'),
                function (string $attribute, string $username, Closure $fail): void {
                    $nik = $this->input('nik');
                    if ((is_string($nik) && $username === strtolower($nik))
                        || Karyawan::query()->whereRaw('LOWER(nik) = ?', [$username])->exists()) {
                        $fail('Username tidak boleh sama dengan NIK karyawan.');
                    }
                },
            ],
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'ulang_tahun' => ['sometimes', 'nullable', new HariBulan()],
            'jabatan' => ['nullable', 'string', 'max:60'],
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'kode_dept' => ['nullable', Rule::exists('departemen', 'kode_dept')],
            'kode_cabang' => ['required', Rule::exists('cabang', 'kode_cabang')],
            'cabang_tambahan' => ['sometimes', 'array'],
            'cabang_tambahan.*' => ['nullable', 'string', 'distinct', Rule::exists('cabang', 'kode_cabang')],
            'jatah_cuti' => ['nullable', 'integer', 'between:0,60'],
            'aktif' => ['nullable', 'boolean'],
            'boleh_presensi_luar' => ['nullable', 'boolean'],
            'password' => [$edit ? 'nullable' : 'required', 'string', 'min:8'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function attributes(): array
    {
        return ['nik' => 'NIK', 'kode_dept' => 'departemen', 'kode_cabang' => 'cabang', 'jatah_cuti' => 'jatah cuti', 'password' => 'kata sandi'];
    }
}
