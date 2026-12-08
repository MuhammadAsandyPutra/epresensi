<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenempatanCabang extends Model
{
    protected $table = 'penempatan_cabang';

    public $timestamps = false;

    protected $fillable = ['nik', 'awal_minggu', 'kode_cabang'];

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'kode_cabang', 'kode_cabang');
    }
}
