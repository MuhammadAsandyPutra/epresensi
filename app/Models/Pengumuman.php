<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class Pengumuman extends Model
{
    protected $table = 'pengumuman';

    protected $fillable = ['judul', 'pesan', 'mulai_pada', 'selesai_pada'];

    protected function casts(): array
    {
        return [
            'mulai_pada' => 'datetime',
            'selesai_pada' => 'datetime',
            'ditarik_pada' => 'datetime',
        ];
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /** Awal termasuk dalam masa tayang, akhir tidak. Tidak perlu menjalankan cron. */
    public function scopeTayang(Builder $query): Builder
    {
        $sekarang = now();

        return $query->whereNull('ditarik_pada')
            ->where('mulai_pada', '<=', $sekarang)
            ->where(fn (Builder $q) => $q->whereNull('selesai_pada')->orWhere('selesai_pada', '>', $sekarang));
    }

    public static function untukDashboard(): Collection
    {
        // Akses presensi tetap tersedia selama pembaruan sebelum migrasi dijalankan.
        if (! Schema::hasTable('pengumuman')) {
            return collect();
        }

        return static::query()->tayang()->latest('mulai_pada')->latest('id')
            ->get(['id', 'judul', 'pesan', 'mulai_pada']);
    }

    public function statusTayang(): string
    {
        $sekarang = now();

        return match (true) {
            $this->ditarik_pada !== null => 'Ditarik',
            $this->selesai_pada?->lte($sekarang) === true => 'Berakhir',
            $this->mulai_pada->gt($sekarang) => 'Terjadwal',
            default => 'Tayang',
        };
    }

    public function dapatDiubah(): bool
    {
        return in_array($this->statusTayang(), ['Tayang', 'Terjadwal'], true);
    }
}
