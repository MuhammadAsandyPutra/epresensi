<?php

namespace App\Enums;

/** Disimpan di kolom pengajuan_izin.status (1 = izin, 2 = sakit — kompatibel dengan data lama). */
enum JenisPengajuan: int
{
    case Izin = 1;
    case Sakit = 2;
    case Cuti = 3;
    case TugasLuar = 4;
    case Melahirkan = 5;
    case PerpanjanganMelahirkan = 6;
    case Menikah = 7;

    public function cutiKhusus(): bool
    {
        return $this->maternitas() || $this === self::Menikah;
    }

    public function ikon(): string
    {
        return match ($this) {
            self::Izin => 'document-text-outline',
            self::Sakit => 'heart-outline',
            self::Cuti => 'calendar-outline',
            self::TugasLuar => 'briefcase-outline',
            self::Melahirkan => 'heart-circle-outline',
            self::PerpanjanganMelahirkan => 'add-circle-outline',
            self::Menikah => 'rose-outline',
        };
    }

    public function maternitas(): bool
    {
        return in_array($this, [self::Melahirkan, self::PerpanjanganMelahirkan], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Izin => 'Izin',
            self::Sakit => 'Sakit',
            self::Cuti => 'Cuti',
            self::Menikah => 'Cuti Menikah',
            self::TugasLuar => 'Tugas Luar',
            self::Melahirkan => 'Cuti Melahirkan',
            self::PerpanjanganMelahirkan => 'Perpanjangan Cuti Melahirkan',
        };
    }

    public function warna(): string
    {
        return match ($this) {
            self::Izin => 'info',
            self::Sakit => 'warning',
            self::Cuti, self::Menikah, self::Melahirkan, self::PerpanjanganMelahirkan => 'primary',
            self::TugasLuar => 'purple',
        };
    }

    /** Izin & sakit dapat berdokumen (keterangan + surat); tanpa dokumen keduanya memotong cuti tahunan. */
    public function bisaBerdokumen(): bool
    {
        return $this === self::Izin || $this === self::Sakit;
    }

    public function memakaiSaldoCuti(): bool
    {
        return $this === self::Cuti;
    }

    /**
     * Izin/sakit/cuti membebaskan karyawan dari presensi. Tugas luar TIDAK: karyawan tetap
     * presensi (selfie + GPS) dari lokasi tugas; yang dilewati hanya pengecekan radius kantor.
     */
    public function membebaskanPresensi(): bool
    {
        return $this !== self::TugasLuar;
    }
}
