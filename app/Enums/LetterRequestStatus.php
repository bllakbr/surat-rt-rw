<?php

namespace App\Enums;

enum LetterRequestStatus: string
{
    case Diajukan = 'diajukan';
    case SedangDitinjau = 'sedang_ditinjau';
    case PerluPerbaikan = 'perlu_perbaikan';
    case Disetujui = 'disetujui';
    case Selesai = 'selesai';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Diajukan => [
                self::SedangDitinjau,
                self::PerluPerbaikan,
                self::Disetujui,
                self::Ditolak,
                self::Dibatalkan,
            ],
            self::SedangDitinjau => [self::PerluPerbaikan, self::Disetujui, self::Ditolak],
            self::PerluPerbaikan => [self::Diajukan, self::Dibatalkan],
            self::Disetujui => [self::Selesai],
            self::Selesai, self::Ditolak, self::Dibatalkan => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Diajukan',
            self::SedangDitinjau => 'Sedang Ditinjau',
            self::PerluPerbaikan => 'Perlu Perbaikan',
            self::Disetujui => 'Disetujui',
            self::Selesai => 'Selesai',
            self::Ditolak => 'Ditolak',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Diajukan => 'bg-yellow-100 text-yellow-800',
            self::SedangDitinjau => 'bg-blue-100 text-blue-800',
            self::PerluPerbaikan => 'bg-orange-100 text-orange-800',
            self::Disetujui => 'bg-green-100 text-green-800',
            self::Selesai => 'bg-emerald-100 text-emerald-800',
            self::Ditolak => 'bg-red-100 text-red-800',
            self::Dibatalkan => 'bg-gray-100 text-gray-800',
        };
    }

    public function canBePrinted(): bool
    {
        return in_array($this, [self::Disetujui, self::Selesai], true);
    }

    public function canBeEditedByWarga(): bool
    {
        return in_array($this, [self::Diajukan, self::PerluPerbaikan], true);
    }

    public function canBeCancelledByWarga(): bool
    {
        return $this->canTransitionTo(self::Dibatalkan);
    }
}
