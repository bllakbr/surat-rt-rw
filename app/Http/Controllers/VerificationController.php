<?php

namespace App\Http\Controllers;

use App\Models\LetterRequest;
use App\Models\RtRwSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function show(string $verificationToken): View
    {
        $letterRequest = LetterRequest::query()
            ->select([
                'id',
                'user_id',
                'letter_type_id',
                'status',
                'letter_number',
                'approved_at',
                'expires_at',
                'revoked_at',
                'verification_token',
            ])
            ->with(['user:id,name,rt,rw', 'letterType:id,name'])
            ->where('verification_token', $verificationToken)
            ->first();

        return view('verification.show', [
            'letterRequest' => $letterRequest,
            'isValid' => $letterRequest?->isVerificationValid() ?? false,
            'settings' => RtRwSetting::current(),
        ]);
    }

    public function check(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'uuid'],
        ], [
            'token.required' => 'Token verifikasi wajib diisi.',
            'token.uuid' => 'Format token verifikasi tidak valid.',
        ]);

        return redirect()->route('verification.show', [
            'verificationToken' => $validated['token'],
        ]);
    }
}
