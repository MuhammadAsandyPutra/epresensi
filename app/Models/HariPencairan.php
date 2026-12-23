<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HariPencairan extends Model
{
    protected $table = 'hari_pencairan';

    public $timestamps = false;

    protected $fillable = ['nik', 'tanggal', 'aktif'];
}
