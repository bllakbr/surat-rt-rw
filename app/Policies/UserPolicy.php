<?php

namespace App\Policies;

use App\Models\RtRwSetting;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive() && $user->isAdmin();
    }

    public function viewResident(User $user, User $target): bool
    {
        return $this->canManageResident($user, $target);
    }

    public function verifyResident(User $user, User $target): bool
    {
        return $this->canManageResident($user, $target)
            && $target->isVerificationPending();
    }

    public function rejectResident(User $user, User $target): bool
    {
        return $this->canManageResident($user, $target)
            && $target->isVerificationPending();
    }

    public function requestResidentCorrection(User $user, User $target): bool
    {
        return $this->canManageResident($user, $target)
            && $target->isVerificationPending();
    }

    public function createAdministrator(User $user): Response
    {
        if ($user->isActive() && $user->isSuperAdmin()) {
            return Response::allow();
        }

        return Response::deny('Hanya super admin yang dapat menambah pengurus.');
    }

    public function updatePosition(User $user, User $target): Response
    {
        if ($user->isActive()
            && $user->isAdmin()
            && $target->isAdmin()
            && (! $target->isSuperAdmin() || $user->isSuperAdmin())) {
            return Response::allow();
        }

        return Response::deny('Anda tidak berwenang mengubah jabatan pengurus ini.');
    }

    public function changeMembership(User $user, User $target): Response
    {
        if ($user->is($target)) {
            return Response::deny('Anda tidak dapat menonaktifkan atau menurunkan akun sendiri.');
        }

        if ($user->isActive() && $user->isSuperAdmin() && $target->isAdmin()) {
            return Response::allow();
        }

        return Response::deny('Hanya super admin yang dapat mengubah status atau menurunkan pengurus.');
    }

    public function delete(User $user, User $target): Response
    {
        if (! $user->is($target)) {
            return Response::deny();
        }

        if ($target->isAdmin()) {
            return Response::deny('Akun pengurus tidak dapat dihapus permanen. Kelola statusnya melalui menu Pengurus.');
        }

        return Response::allow();
    }

    private function canManageResident(User $user, User $target): bool
    {
        if (! $user->isActive() || ! $user->isAdmin() || ! $target->isWarga()) {
            return false;
        }

        $settings = RtRwSetting::current();

        return $target->rt === User::normalizeRtRw($settings->rt_name)
            && $target->rw === User::normalizeRtRw($settings->rw_name);
    }
}
