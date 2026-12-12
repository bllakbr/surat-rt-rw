<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class RtRwSetting extends Model
{
    public const RT_NAME = '005';

    public const RW_NAME = '004';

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
        $setting->rt_name = self::RT_NAME;
        $setting->rw_name = self::RW_NAME;
        $setting->letter_number_format = self::DEFAULT_LETTER_NUMBER_FORMAT;
        $setting->service_hours = self::DEFAULT_SERVICE_HOURS;

        return $setting;
    }

    public function formattedWhatsapp(): ?string
    {
        $phone = User::normalizePhoneNumber($this->whatsapp);

        if (! $phone) {
            return null;
        }

        if (preg_match('/^62(\d{3})(\d{4})(\d{3,4})$/', $phone, $matches) !== 1) {
            return $phone;
        }

        return '+62 '.$matches[1].'-'.$matches[2].'-'.$matches[3];
    }

    public function mapsUrl(): ?string
    {
        $address = trim((string) $this->secretariat_address);

        if ($address === '' || $address === '-' || Str::contains(Str::lower($address), 'contoh')) {
            return null;
        }

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($address);
    }

    public function serviceStatus(): ?string
    {
        $hours = trim((string) $this->service_hours);

        if (! preg_match('/Senin\s*[–-]\s*Jumat.*?(\d{1,2})[.:](\d{2}).*?(\d{1,2})[.:](\d{2})/iu', $hours, $matches)) {
            return null;
        }

        $now = now('Asia/Jakarta');
        $opensAt = $now->copy()->setTime((int) $matches[1], (int) $matches[2]);
        $closesAt = $now->copy()->setTime((int) $matches[3], (int) $matches[4]);

        if ($now->isWeekday() && $now->betweenIncluded($opensAt, $closesAt)) {
            return 'Buka sekarang';
        }

        return 'Tutup sekarang';
    }

    public function nextServiceOpeningLabel(): ?string
    {
        $hours = trim((string) $this->service_hours);

        if (! preg_match('/Senin\s*[–-]\s*Jumat.*?(\d{1,2})[.:](\d{2}).*?(\d{1,2})[.:](\d{2})/iu', $hours, $matches)) {
            return null;
        }

        $now = now('Asia/Jakarta');
        $opensAt = $now->copy()->setTime((int) $matches[1], (int) $matches[2]);
        $closesAt = $now->copy()->setTime((int) $matches[3], (int) $matches[4]);

        if ($now->isWeekday() && $now->lt($opensAt)) {
            return 'Hari ini pukul '.$opensAt->format('H.i').' WIB';
        }

        if ($now->isWeekday() && $now->lte($closesAt)) {
            return null;
        }

        $nextOpening = $now->copy()->startOfDay()->setTime((int) $matches[1], (int) $matches[2]);

        if (! $now->isSaturday() && ! $now->isSunday()) {
            $nextOpening->addDay();
        } elseif ($now->isSaturday()) {
            $nextOpening->addDays(2);
        } else {
            $nextOpening->addDay();
        }

        while (! $nextOpening->isWeekday()) {
            $nextOpening->addDay();
        }

        $dayName = $nextOpening->isToday() ? 'Hari ini' : $nextOpening->translatedFormat('l');

        return $dayName.' pukul '.$nextOpening->format('H.i').' WIB';
    }
}
