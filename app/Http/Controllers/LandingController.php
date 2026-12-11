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

        return view('welcome', [
            'settings' => $settings,
            'letterTypes' => LetterType::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'whatsappUrl' => filled($phone) ? "https://wa.me/{$phone}" : null,
        ]);
    }
}
