<?php

namespace App\Http\Controllers;

use App\Enums\UserVerificationStatus;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $oldKtpPath = $user->ktp_path;
        $newKtpPath = null;

        try {
            $user->fill($request->safe()->only([
                'name',
                'email',
                'nik',
                'no_hp',
                'alamat',
                'rt',
                'rw',
            ]));

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $identityChanged = $user->isDirty(['nik', 'rt', 'rw']);

            if ($user->isWarga() && (
                ($identityChanged && $user->isVerified())
                || in_array($user->verification_status, [
                    UserVerificationStatus::BelumLengkap,
                    UserVerificationStatus::Ditolak,
                ], true)
            ) && $user->isProfileComplete()) {
                $user->verification_status = UserVerificationStatus::MenungguVerifikasi;
                $user->verification_rejected_reason = null;
                $user->verification_reviewed_at = null;
                $user->verified_by_id = null;
            }

            $file = $request->validated('ktp');

            if ($file !== null) {
                if (! $file instanceof UploadedFile) {
                    throw new RuntimeException('Unable to read the KTP upload.');
                }

                $newKtpPath = $file->store('resident-ktp', 's3');

                if (! is_string($newKtpPath)) {
                    throw new RuntimeException('Unable to store the KTP upload.');
                }

                $user->ktp_path = $newKtpPath;
            }

            $user->save();
        } catch (\Throwable $exception) {
            if ($newKtpPath !== null) {
                Storage::disk('s3')->delete($newKtpPath);
            }

            throw $exception;
        }

        if ($newKtpPath !== null && $oldKtpPath !== null && $oldKtpPath !== $newKtpPath) {
            Storage::disk('s3')->delete($oldKtpPath);
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Gate::authorize('delete', $request->user());

        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
