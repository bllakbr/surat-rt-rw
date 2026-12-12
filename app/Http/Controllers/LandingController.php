<?php

namespace App\Http\Controllers;

use App\Models\LetterType;
use App\Models\RtRwSetting;
use App\Models\User;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function __invoke(): View
    {
        $settings = RtRwSetting::current();
        $phone = User::normalizePhoneNumber($settings->whatsapp);
        $letterTypes = LetterType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (LetterType $letterType): LetterType => $this->addLandingMetadata($letterType));

        return view('welcome', [
            'settings' => $settings,
            'letterTypes' => $letterTypes,
            'whatsappUrl' => filled($phone) ? "https://wa.me/{$phone}" : null,
            'whatsappLabel' => $settings->formattedWhatsapp(),
            'mapsUrl' => $settings->mapsUrl(),
            'serviceStatus' => $settings->serviceStatus(),
            'nextServiceOpening' => $settings->nextServiceOpeningLabel(),
        ]);
    }

    private function addLandingMetadata(LetterType $letterType): LetterType
    {
        $name = mb_strtolower($letterType->name);

        $category = match (true) {
            str_contains($name, 'kelahiran'), str_contains($name, 'kematian') => 'peristiwa',
            str_contains($name, 'usaha'), str_contains($name, 'tidak mampu') => 'ekonomi',
            str_contains($name, 'pengantar') => 'pengantar',
            default => 'keterangan',
        };

        $icon = match (true) {
            str_contains($name, 'domisili') => 'home',
            str_contains($name, 'kelahiran') => 'baby',
            str_contains($name, 'kematian') => 'memorial',
            str_contains($name, 'usaha') => 'business',
            str_contains($name, 'tidak mampu') => 'support',
            str_contains($name, 'ktp') || str_contains($name, 'kk') => 'identity',
            str_contains($name, 'pernikahan') => 'marriage',
            str_contains($name, 'skck') => 'shield',
            str_contains($name, 'pindah') || str_contains($name, 'datang') => 'move',
            default => 'document',
        };

        $ctaLabel = match ($letterType->slug) {
            'surat-keterangan-domisili' => 'Ajukan Domisili',
            'surat-keterangan-kelahiran' => 'Ajukan Kelahiran',
            'surat-keterangan-kematian' => 'Ajukan Kematian',
            'surat-keterangan-usaha' => 'Ajukan Usaha',
            'surat-keterangan-tidak-mampu-sktm' => 'Ajukan SKTM',
            'surat-pengantar-untuk-pembuatan-ktp-kk' => 'Ajukan KTP/KK',
            'surat-pengantar-untuk-pengurusan-pernikahan' => 'Ajukan Pernikahan',
            'surat-pengantar-untuk-pengurusan-skck' => 'Ajukan SKCK',
            'surat-keterangan-pindah-datang' => 'Ajukan Pindah/Datang',
            default => 'Ajukan Surat',
        };

        $letterType->setAttribute('landing_category', $category);
        $letterType->setAttribute('landing_icon', $icon);
        $letterType->setAttribute('landing_cta_label', $ctaLabel);

        return $letterType;
    }
}
