<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Kredensial biometrik (passkey) milik karyawan: satu baris per perangkat. */
class PasskeyKaryawan extends Model
{
    protected $table = 'passkey_karyawan';

    public $timestamps = false;

    protected $fillable = ['nik', 'credential_id', 'public_key', 'alg', 'sign_count', 'nama', 'transports', 'terakhir_dipakai', 'created_at'];

    protected $hidden = ['public_key'];

    protected function casts(): array
    {
        return [
            'alg' => 'integer',
            'sign_count' => 'integer',
            'transports' => 'array',
            'terakhir_dipakai' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'nik', 'nik');
    }
}
