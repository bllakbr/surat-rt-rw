<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RtRwSetting extends Model
{
    public const DEFAULT_LETTER_NUMBER_FORMAT = '{urut:3}/RT.{rt}/RW.{rw}/{bulan_romawi}/{tahun}';

    public const DEFAULT_SERVICE_HOURS = 'Senin–Jumat, 08.00–16.00 WIB';

    protected $fillable = [
        'rt_name',
        'rw_name',
        'kelurahan',
        'kecamatan',
        'kota',
        'provinsi',
        'secretariat_address',
        'postal_code',
        'whatsapp',
        'service_hours',
        'rt_signer_name',
        'rt_signer_position',
        'rw_signer_name',
        'rw_signer_position',
        'letter_number_format',
    ];

    public static function current(): self
    {
        $setting = self::query()->find(1);

        if ($setting !== null) {
            return $setting;
        }

        $setting = new self;
        $setting->id = 1;
        $setting->letter_number_format = self::DEFAULT_LETTER_NUMBER_FORMAT;
        $setting->service_hours = self::DEFAULT_SERVICE_HOURS;

        return $setting;
    }
}
