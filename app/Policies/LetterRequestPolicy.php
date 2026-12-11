<?php

namespace App\Policies;

use App\Enums\LetterRequestStatus;
use App\Models\LetterRequest;
use App\Models\RtRwSetting;
use App\Models\User;

class LetterRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Admin dalam RT/RW yang sama boleh melihat pengajuan, warga hanya miliknya.
     */
    public function view(User $user, LetterRequest $letterRequest): bool
    {
        return $this->canManage($user, $letterRequest) || $this->isOwner($user, $letterRequest);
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
        return $this->canManage($user, $letterRequest)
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
            && ($this->canManage($user, $letterRequest) || $this->isOwner($user, $letterRequest));
    }

    public function revoke(User $user, LetterRequest $letterRequest): bool
    {
        return $this->canManage($user, $letterRequest)
            && in_array($letterRequest->status, [
                LetterRequestStatus::Disetujui,
                LetterRequestStatus::Selesai,
            ], true)
            && $letterRequest->revoked_at === null;
    }

    private function canManage(User $user, LetterRequest $letterRequest): bool
    {
        if (! $user->isAdmin()) {
            return false;
        }

        $applicant = $letterRequest->user;

        if ($applicant === null) {
            return false;
        }

        $settings = RtRwSetting::current();

        return $applicant->rt === User::normalizeRtRw($settings->rt_name)
            && $applicant->rw === User::normalizeRtRw($settings->rw_name);
    }
}
