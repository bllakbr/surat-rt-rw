<?php

namespace App\Enums;

enum UserVerificationStatus: string
{
    case BelumLengkap = 'belum_lengkap';
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case Terverifikasi = 'terverifikasi';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::BelumLengkap => 'Belum Lengkap',
            self::MenungguVerifikasi => 'Menunggu Verifikasi',
            self::Terverifikasi => 'Terverifikasi',
            self::Ditolak => 'Ditolak',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::BelumLengkap => 'bg-yellow-100 text-yellow-800',
            self::MenungguVerifikasi => 'bg-yellow-100 text-yellow-800',
            self::Terverifikasi => 'bg-green-100 text-green-800',
            self::Ditolak => 'bg-red-100 text-red-800',
        };
    }
}
