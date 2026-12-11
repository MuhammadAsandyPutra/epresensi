<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BadgeKaryawan extends Model
{
    protected $table = 'badge_karyawan';

    protected $fillable = ['nik', 'kode', 'tanggal_diraih', 'dicabut_pada'];

    protected function casts(): array
    {
        return ['dicabut_pada' => 'datetime'];
    }
}
