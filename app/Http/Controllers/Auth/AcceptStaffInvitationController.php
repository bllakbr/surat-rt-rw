<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AdminInvitation;
use App\Models\StaffAudit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AcceptStaffInvitationController extends Controller
{
    public function show(string $token): View
    {
        $invitation = $this->findValidInvitation($token);

        return view('auth.accept-staff-invitation', compact('invitation', 'token'));
    }

    public function store(Request $request, string $token): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal :min karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        DB::transaction(function () use ($validated, $token): void {
            $invitation = AdminInvitation::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->first();

            if ($invitation === null || $invitation->used_at !== null || $invitation->expires_at->isPast()) {
                throw ValidationException::withMessages([
                    'password' => 'Tautan undangan tidak berlaku atau sudah kedaluwarsa.',
                ]);
            }

            $user = User::query()->lockForUpdate()->findOrFail($invitation->user_id);

            if (! $user->isAdmin() || $user->is_active) {
                throw ValidationException::withMessages([
                    'password' => 'Tautan undangan tidak berlaku atau sudah digunakan.',
                ]);
            }

            $user->password = $validated['password'];
            $user->is_active = true;
            $user->save();

            $invitation->used_at = now();
            $invitation->save();

            StaffAudit::create([
                'actor_id' => $user->id,
                'target_user_id' => $user->id,
                'action' => 'accept_invitation',
                'changes' => [
                    'before' => ['is_active' => false],
                    'after' => ['is_active' => true, 'password_set' => true],
                ],
            ]);
        });

        return redirect()->route('login')
            ->with('status', 'Kata sandi berhasil diatur. Silakan masuk.');
    }

    private function findValidInvitation(string $token): AdminInvitation
    {
        $invitation = AdminInvitation::query()
            ->with('user')
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();

        abort_if(
            $invitation === null || ! $invitation->user->isAdmin() || $invitation->user->is_active,
            403,
            'Tautan undangan tidak berlaku atau sudah kedaluwarsa.'
        );

        return $invitation;
    }
}
