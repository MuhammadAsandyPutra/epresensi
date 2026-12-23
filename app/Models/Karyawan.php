<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** Akun karyawan (guard `karyawan`, login memakai NIK atau username). */
class Karyawan extends Authenticatable
{
    protected $table = 'karyawan';

    protected $primaryKey = 'nik';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'nik', 'username', 'nama_lengkap', 'jabatan', 'no_hp', 'foto', 'kode_dept', 'kode_cabang',
        'password', 'aktif', 'jatah_cuti', 'boleh_presensi_luar', 'password_diganti_pada',
    ];

    protected $hidden = ['password', 'remember_token', 'ulang_tahun'];

    /** Catat bulan nonaktif dari jalur mana pun agar nominal bulanan tidak terus dihitung. */
    protected static function booted(): void
    {
        static::updating(function (self $karyawan) {
            if ($karyawan->isDirty('aktif')) {
                $karyawan->nonaktif_bulan = $karyawan->aktif ? null : now()->format('Y-m');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'aktif' => 'boolean',
            'boleh_presensi_luar' => 'boolean',
            'jatah_cuti' => 'integer',
            'password_diganti_pada' => 'datetime',
        ];
    }

    public static function nikUntukLogin(string $identitas): ?string
    {
        return static::query()->whereKey($identitas)->value('nik')
            ?? static::query()->where('username', strtolower($identitas))->value('nik');
    }

    public function departemen(): BelongsTo
    {
        return $this->belongsTo(Departemen::class, 'kode_dept', 'kode_dept');
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'kode_cabang', 'kode_cabang');
    }

    public function cabangTambahan(): BelongsToMany
    {
        return $this->belongsToMany(Cabang::class, 'cabang_tambahan_karyawan', 'nik', 'kode_cabang');
    }

    public function passkeys(): HasMany
    {
        return $this->hasMany(PasskeyKaryawan::class, 'nik', 'nik');
    }

    /** Kata sandi masih yang diberikan HR/Admin (bawaan atau hasil reset), belum diganti karyawan sendiri. */
    public function sandiBelumDiganti(): bool
    {
        return $this->password_diganti_pada === null;
    }

    /**
     * Dipakai HR/Admin saat membuat akun atau mereset sandi: tandai sandi sebagai sementara dan
     * cabut semua biometrik (perangkat lama bisa saja hilang atau berpindah tangan).
     */
    public function setelSandiSementara(string $sandi): void
    {
        $this->forceFill(['password' => $sandi, 'password_diganti_pada' => null])->save();
        $this->passkeys()->delete();
    }

    public function presensi(): HasMany
    {
        return $this->hasMany(Presensi::class, 'nik', 'nik');
    }

    public function pengajuan(): HasMany
    {
        return $this->hasMany(PengajuanIzin::class, 'nik', 'nik');
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(JadwalKaryawan::class, 'nik', 'nik');
    }

    public function skemaTunjangan(): HasMany
    {
        return $this->hasMany(SkemaTunjangan::class, 'nik', 'nik')->orderByDesc('berlaku_mulai');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function namaDepan(): string
    {
        return explode(' ', trim($this->nama_lengkap))[0] ?? $this->nama_lengkap;
    }

    /** Jatah cuti tahunan: nilai per karyawan, atau default dari pengaturan. */
    public function jatahCutiTahunan(): int
    {
        return (int) ($this->jatah_cuti ?: Pengaturan::ambil('cuti.jatah_tahunan'));
    }
}
