<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PencairanTunjangan extends Model
{
    public const DIAJUKAN = 'Diajukan';

    public const DIBAYAR = 'Dibayar';

    public const BATAL = 'Dibatalkan';

    protected $table = 'pencairan_tunjangan';

    protected $fillable = [
        'nik', 'bulan', 'identitas', 'mulai', 'sampai', 'makan', 'transport', 'status',
        'dibuat_oleh', 'petugas', 'diproses_oleh', 'diproses_pada', 'referensi', 'alasan_batal',
    ];

    protected function casts(): array
    {
        return ['identitas' => 'array', 'diproses_pada' => 'datetime'];
    }

    public function hari(): HasMany
    {
        return $this->hasMany(HariPencairan::class, 'pencairan_id')->orderBy('tanggal');
    }

    public function nominal(): int
    {
        return $this->hari->count() * ($this->makan + $this->transport);
    }

    public function nomor(): string
    {
        return 'TJG-'.str_replace('-', '', $this->bulan).'-'.str_pad($this->id, 6, '0', STR_PAD_LEFT);
    }
}
