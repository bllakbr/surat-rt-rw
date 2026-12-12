<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AdminInvitationMail;
use App\Models\AdminInvitation;
use App\Models\RtRwSetting;
use App\Models\StaffAudit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        $staff = User::query()
            ->where('role', User::ROLE_ADMIN)
            ->with('latestInvitation')
            ->orderBy('position')
            ->orderBy('name')
            ->paginate(15);

        $configuredEmail = config('seeding.admin_email');
        $configuredEmail = is_string($configuredEmail) ? strtolower(trim($configuredEmail)) : null;
        $activeSuperAdministratorCount = User::query()
            ->where('role', User::ROLE_ADMIN)
            ->where('is_active', true)
            ->where(function (Builder $query) use ($configuredEmail): void {
                $query->where('is_super_admin', true);

                if (is_string($configuredEmail) && $configuredEmail !== '') {
                    $query->orWhere('email', $configuredEmail);
                }
            })
            ->count();

        return view('admin.staff.index', compact('staff', 'activeSuperAdministratorCount'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('createAdministrator', User::class);

        $search = trim($request->string('search')->toString());
        $residents = collect();

        if ($search !== '') {
            $settings = RtRwSetting::current();
            $residents = User::query()
                ->where('role', User::ROLE_WARGA)
                ->where('rt', User::normalizeRtRw($settings->rt_name))
                ->where('rw', User::normalizeRtRw($settings->rw_name))
                ->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");

                    if (preg_match('/^[0-9]{16}$/', $search) === 1) {
                        $query->orWhere('nik_hash', User::hashNik($search));
                    }
                })
                ->orderBy('name')
                ->limit(20)
                ->get();
        }

        return view('admin.staff.create', compact('residents', 'search'));
    }

    public function promote(Request $request): RedirectResponse
    {
        Gate::authorize('createAdministrator', User::class);

        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'position' => ['required', 'string', 'max:100'],
        ], [
            'identifier.required' => 'Email atau NIK warga wajib diisi.',
            'identifier.string' => 'Email atau NIK harus berupa teks.',
            'identifier.max' => 'Email atau NIK terlalu panjang.',
            'position.required' => 'Jabatan wajib diisi.',
            'position.string' => 'Jabatan harus berupa teks.',
            'position.max' => 'Jabatan maksimal 100 karakter.',
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $settings = RtRwSetting::current();
            $resident = User::query()
                ->where('role', User::ROLE_WARGA)
                ->where('rt', User::normalizeRtRw($settings->rt_name))
                ->where('rw', User::normalizeRtRw($settings->rw_name))
                ->where(function (Builder $query) use ($validated): void {
                    $query->where('email', $validated['identifier']);

                    if (preg_match('/^[0-9]{16}$/', $validated['identifier']) === 1) {
                        $query->orWhere('nik_hash', User::hashNik($validated['identifier']));
                    }
                })
                ->lockForUpdate()
                ->first();

            if ($resident === null) {
                throw ValidationException::withMessages([
                    'identifier' => 'Warga dengan email atau NIK tersebut tidak ditemukan.',
                ]);
            }

            $before = [
                'role' => $resident->role,
                'position' => $resident->position,
            ];
            $resident->role = User::ROLE_ADMIN;
            $resident->position = $validated['position'];
            $resident->is_active = true;
            $resident->is_super_admin = false;
            $resident->save();

            $this->recordAudit($request->user(), $resident, 'promote', [
                'before' => $before,
                'after' => [
                    'role' => $resident->role,
                    'position' => $resident->position,
                ],
            ]);
        });

        return redirect()->route('admin.staff.index')
            ->with('success', 'Warga berhasil diangkat menjadi pengurus.');
    }

    public function invite(Request $request): RedirectResponse
    {
        Gate::authorize('createAdministrator', User::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'position' => ['required', 'string', 'max:100'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.string' => 'Nama harus berupa teks.',
            'name.max' => 'Nama maksimal 255 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.string' => 'Email harus berupa teks.',
            'email.lowercase' => 'Email harus menggunakan huruf kecil.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'position.required' => 'Jabatan wajib diisi.',
            'position.string' => 'Jabatan harus berupa teks.',
            'position.max' => 'Jabatan maksimal 100 karakter.',
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $user = new User;
            $user->name = $validated['name'];
            $user->email = $validated['email'];
            $user->password = Str::random(64);
            $user->role = User::ROLE_ADMIN;
            $user->position = $validated['position'];
            $user->is_active = false;
            $user->is_super_admin = false;
            $user->save();

            $token = Str::random(64);
            AdminInvitation::create([
                'user_id' => $user->id,
                'invited_by_id' => $request->user()->id,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addHours(48),
            ]);

            Mail::to($user->email)->send(new AdminInvitationMail(
                route('staff-invitations.show', ['token' => $token])
            ));

            $this->recordAudit($request->user(), $user, 'invite', [
                'after' => [
                    'role' => $user->role,
                    'position' => $user->position,
                    'is_active' => $user->is_active,
                ],
            ]);
        });

        return redirect()->route('admin.staff.index')
            ->with('success', 'Undangan pengurus berhasil dikirim dan berlaku selama 48 jam.');
    }

    public function resendInvitation(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('createAdministrator', User::class);

        DB::transaction(function () use ($request, $user): void {
            $previousInvitation = AdminInvitation::query()
                ->where('user_id', $user->id)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            $target = User::query()->lockForUpdate()->findOrFail($user->id);

            if (! $target->isAdmin() || $target->is_active || $previousInvitation === null || $previousInvitation->used_at !== null) {
                throw ValidationException::withMessages([
                    'staff' => 'Undangan tidak dapat dikirim ulang untuk akun ini.',
                ]);
            }

            $previousInvitation->used_at = now();
            $previousInvitation->save();

            $token = Str::random(64);
            $newInvitation = AdminInvitation::create([
                'user_id' => $target->id,
                'invited_by_id' => $request->user()->id,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addHours(48),
            ]);

            Mail::to($target->email)->send(new AdminInvitationMail(
                route('staff-invitations.show', ['token' => $token])
            ));

            $this->recordAudit($request->user(), $target, 'resend_invitation', [
                'before' => ['invitation_expires_at' => $previousInvitation->expires_at],
                'after' => ['invitation_expires_at' => $newInvitation->expires_at],
            ]);
        });

        return redirect()->route('admin.staff.index')
            ->with('success', 'Tautan undangan baru berhasil dikirim dan berlaku selama 48 jam.');
    }

    public function updatePosition(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('updatePosition', $user);

        $validated = $request->validate([
            'position' => ['required', 'string', 'max:100'],
        ], [
            'position.required' => 'Jabatan wajib diisi.',
            'position.string' => 'Jabatan harus berupa teks.',
            'position.max' => 'Jabatan maksimal 100 karakter.',
        ]);

        DB::transaction(function () use ($validated, $request, $user): void {
            $target = User::query()->lockForUpdate()->findOrFail($user->id);
            $before = $target->position;
            $target->position = $validated['position'];
            $target->save();

            $this->recordAudit($request->user(), $target, 'update_position', [
                'before' => ['position' => $before],
                'after' => ['position' => $target->position],
            ]);
        });

        return redirect()->route('admin.staff.index')
            ->with('success', 'Jabatan pengurus berhasil diperbarui.');
    }

    public function activate(Request $request, User $user): RedirectResponse
    {
        $this->changeActiveStatus($request, $user, true);

        return redirect()->route('admin.staff.index')
            ->with('success', 'Akun pengurus berhasil diaktifkan.');
    }

    public function deactivate(Request $request, User $user): RedirectResponse
    {
        $this->changeActiveStatus($request, $user, false);

        return redirect()->route('admin.staff.index')
            ->with('success', 'Akun pengurus berhasil dinonaktifkan.');
    }

    public function demote(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('changeMembership', $user);

        DB::transaction(function () use ($request, $user): void {
            $target = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($target->isSuperAdmin() && $this->lockActiveSuperAdministrators()->count() <= 1) {
                throw ValidationException::withMessages([
                    'staff' => 'Pengurus ini adalah super admin aktif terakhir dan tidak dapat diturunkan.',
                ]);
            }

            $before = [
                'role' => $target->role,
                'position' => $target->position,
                'is_super_admin' => $target->is_super_admin,
            ];
            $target->role = User::ROLE_WARGA;
            $target->position = null;
            $target->is_super_admin = false;
            $target->save();

            $this->recordAudit($request->user(), $target, 'demote', [
                'before' => $before,
                'after' => [
                    'role' => $target->role,
                    'position' => $target->position,
                    'is_super_admin' => $target->is_super_admin,
                ],
            ]);
        });

        return redirect()->route('admin.staff.index')
            ->with('success', 'Pengurus berhasil diturunkan menjadi warga.');
    }

    private function changeActiveStatus(Request $request, User $user, bool $isActive): void
    {
        Gate::authorize('changeMembership', $user);

        DB::transaction(function () use ($request, $user, $isActive): void {
            $target = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($isActive && AdminInvitation::query()
                ->where('user_id', $target->id)
                ->whereNull('used_at')
                ->exists()) {
                throw ValidationException::withMessages([
                    'staff' => 'Pengurus harus mengatur kata sandi melalui undangan sebelum akunnya diaktifkan.',
                ]);
            }

            if (! $isActive && $target->isSuperAdmin() && $this->lockActiveSuperAdministrators()->count() <= 1) {
                throw ValidationException::withMessages([
                    'staff' => 'Super admin aktif terakhir tidak dapat dinonaktifkan.',
                ]);
            }

            $before = $target->is_active;
            $target->is_active = $isActive;
            $target->save();

            $this->recordAudit($request->user(), $target, $isActive ? 'activate' : 'deactivate', [
                'before' => ['is_active' => $before],
                'after' => ['is_active' => $target->is_active],
            ]);
        });
    }

    private function lockActiveSuperAdministrators(): Collection
    {
        $configuredEmail = config('seeding.admin_email');
        $configuredEmail = is_string($configuredEmail) ? strtolower(trim($configuredEmail)) : null;

        return User::query()
            ->where('role', User::ROLE_ADMIN)
            ->where('is_active', true)
            ->where(function (Builder $query) use ($configuredEmail): void {
                $query->where('is_super_admin', true);

                if (is_string($configuredEmail) && $configuredEmail !== '') {
                    $query->orWhere('email', $configuredEmail);
                }
            })
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function recordAudit(User $actor, User $target, string $action, array $changes): void
    {
        StaffAudit::create([
            'actor_id' => $actor->id,
            'target_user_id' => $target->id,
            'action' => $action,
            'changes' => $changes,
        ]);
    }
}
