<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiburSabtu extends Model
{
    protected $table = 'libur_sabtu_karyawan';

    protected $fillable = [
        'nik', 'tanggal', 'alasan', 'dibuat_oleh', 'aktif',
        'dibatalkan_oleh', 'dibatalkan_pada', 'alasan_batal',
    ];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'dibatalkan_pada' => 'datetime'];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'nik', 'nik');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function pembatal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }
}
