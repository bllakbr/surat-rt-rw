<?php

namespace App\Policies;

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
        return ! $user->isAdmin();
    }

    /**
     * Pemilik boleh mengubah, selama status masih "diajukan".
     */
    public function update(User $user, LetterRequest $letterRequest): bool
    {
        return $this->isOwner($user, $letterRequest)
            && $letterRequest->status === LetterRequest::STATUS_DIAJUKAN;
    }

    /**
     * Pemilik boleh menghapus, selama status masih "diajukan".
     */
    public function delete(User $user, LetterRequest $letterRequest): bool
    {
        return $this->update($user, $letterRequest);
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
            && count($letterRequest->allowedTransitions()) > 0;
    }

    /**
     * Cetak PDF: hanya jika status sudah disetujui, dan diakses oleh pemilik atau admin.
     */
    public function print(User $user, LetterRequest $letterRequest): bool
    {
        return $letterRequest->status === LetterRequest::STATUS_DISETUJUI
            && ($user->isAdmin() || $this->isOwner($user, $letterRequest));
    }
}
