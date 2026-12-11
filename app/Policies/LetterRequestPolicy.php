<?php

namespace App\Policies;

use App\Enums\LetterRequestStatus;
use App\Models\LetterRequest;
use App\Models\User;

class LetterRequestPolicy
{
    /**
     * Admin boleh melihat semua pengajuan, warga hanya miliknya.
     */
    public function view(User $user, LetterRequest $letterRequest): bool
    {
        return $user->isAdmin() || $this->isOwner($user, $letterRequest);
    }

    /**
     * Hanya warga yang boleh mengajukan surat.
     */
    public function create(User $user): bool
    {
        return $user->isWarga()
            && $user->isProfileComplete()
            && $user->hasVerifiedEmail()
            && $user->isVerified();
    }

    /**
     * Pemilik boleh mengubah saat diajukan atau perlu perbaikan.
     */
    public function update(User $user, LetterRequest $letterRequest): bool
    {
        return $this->isOwner($user, $letterRequest)
            && $user->hasVerifiedEmail()
            && $user->isVerified()
            && $letterRequest->status->canBeEditedByWarga();
    }

    /**
     * Pemilik boleh membatalkan saat diajukan atau perlu perbaikan.
     */
    public function cancel(User $user, LetterRequest $letterRequest): bool
    {
        return $this->isOwner($user, $letterRequest)
            && $letterRequest->status->canBeCancelledByWarga();
    }

    private function isOwner(User $user, LetterRequest $letterRequest): bool
    {
        return $letterRequest->user_id === $user->id;
    }

    /**
     * Admin boleh memproses pengajuan yang statusnya belum final.
     */
    public function process(User $user, LetterRequest $letterRequest): bool
    {
        return $user->isAdmin()
            && count($letterRequest->adminAllowedTransitions()) > 0;
    }

    /**
     * Cetak PDF: hanya jika status sudah disetujui, dan diakses oleh pemilik atau admin.
     */
    public function print(User $user, LetterRequest $letterRequest): bool
    {
        return in_array(
            $letterRequest->status,
            [LetterRequestStatus::Disetujui, LetterRequestStatus::Selesai],
            true,
        )
            && ($user->isAdmin() || $this->isOwner($user, $letterRequest));
    }

    public function revoke(User $user, LetterRequest $letterRequest): bool
    {
        return $user->isAdmin()
            && in_array($letterRequest->status, [
                LetterRequestStatus::Disetujui,
                LetterRequestStatus::Selesai,
            ], true)
            && $letterRequest->revoked_at === null;
    }
}
