<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserVerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\RtRwSetting;
use App\Models\StaffAudit;
use App\Models\User;
use App\Services\UploadStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResidentController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(UserVerificationStatus::class)],
        ], [
            'search.string' => 'Pencarian harus berupa teks.',
            'search.max' => 'Pencarian maksimal 100 karakter.',
            'status.IEnum' => 'Status verifikasi tidak valid.',
        ]);

        $settings = RtRwSetting::current();
        $search = trim($validated['search'] ?? '');
        $status = $validated['status'] ?? null;

        $residents = $this->residentQuery($settings, $search, $status)
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();
        $pendingResidentsCount = $this->residentQuery(
            $settings,
            '',
            UserVerificationStatus::MenungguVerifikasi->value,
        )->count();

        return view('admin.residents.index', compact(
            'residents',
            'settings',
            'search',
            'status',
            'pendingResidentsCount',
        ));
    }

    public function show(User $user): View
    {
        Gate::authorize('viewResident', $user);

        $user->load('verifiedBy');
        $ktpUrl = $user->ktp_path !== null
            ? URL::temporarySignedRoute(
                'admin.warga.ktp',
                now()->addMinutes(10),
                ['user' => $user],
            )
            : null;

        return view('admin.residents.show', compact('user', 'ktpUrl'));
    }

    public function ktp(User $user): StreamedResponse
    {
        Gate::authorize('viewResident', $user);

        abort_unless(
            $user->ktp_path !== null && Storage::disk(UploadStorage::disk())->exists($user->ktp_path),
            404,
        );

        $response = Storage::disk(UploadStorage::disk())->response($user->ktp_path);
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');

        return $response;
    }

    public function verify(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('verifyResident', $user);

        DB::transaction(function () use ($request, $user): void {
            $target = User::query()->lockForUpdate()->findOrFail($user->id);

            if (! $target->isVerificationPending() || ! $target->isProfileComplete()) {
                throw ValidationException::withMessages([
                    'verification' => 'Warga belum dapat diverifikasi.',
                ]);
            }

            $before = $target->verification_status;
            $target->verification_status = UserVerificationStatus::Terverifikasi;
            $target->verification_rejected_reason = null;
            $target->verification_reviewed_at = now();
            $target->verified_by_id = $request->user()->id;
            $target->save();

            $this->recordAudit($request, $target, 'verify_resident', [
                'before' => ['verification_status' => $before->value],
                'after' => ['verification_status' => $target->verification_status->value],
            ]);
        });

        return redirect()->route('admin.warga.show', $user)
            ->with('success', 'Akun warga berhasil diverifikasi.');
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('rejectResident', $user);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'reason.required' => 'Alasan penolakan wajib diisi.',
            'reason.string' => 'Alasan penolakan harus berupa teks.',
            'reason.min' => 'Alasan penolakan minimal 10 karakter.',
            'reason.max' => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        $this->updateVerificationStatus(
            $request,
            $user,
            UserVerificationStatus::Ditolak,
            $validated['reason'],
            'reject_resident',
        );

        return redirect()->route('admin.warga.show', $user)
            ->with('success', 'Akun warga berhasil ditolak.');
    }

    public function requestCorrection(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('requestResidentCorrection', $user);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'reason.required' => 'Catatan perbaikan wajib diisi.',
            'reason.string' => 'Catatan perbaikan harus berupa teks.',
            'reason.min' => 'Catatan perbaikan minimal 10 karakter.',
            'reason.max' => 'Catatan perbaikan maksimal 500 karakter.',
        ]);

        $this->updateVerificationStatus(
            $request,
            $user,
            UserVerificationStatus::BelumLengkap,
            $validated['reason'],
            'request_resident_correction',
        );

        return redirect()->route('admin.warga.show', $user)
            ->with('success', 'Permintaan perbaikan berhasil dikirim.');
    }

    private function residentQuery(RtRwSetting $settings, string $search, ?string $status): Builder
    {
        $query = User::query()
            ->where('role', User::ROLE_WARGA)
            ->where('rt', User::normalizeRtRw($settings->rt_name))
            ->where('rw', User::normalizeRtRw($settings->rw_name));

        if ($search !== '') {
            $search = Str::lower($search);
            $query->where(function (Builder $query) use ($search): void {
                $query->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(email) LIKE ?', ["%{$search}%"]);

                if (preg_match('/^[0-9]{16}$/', $search) === 1) {
                    $query->orWhere('nik_hash', User::hashNik($search));
                }
            });
        }

        if ($status !== null) {
            $query->where('verification_status', $status);
        }

        return $query;
    }

    private function updateVerificationStatus(
        Request $request,
        User $user,
        UserVerificationStatus $status,
        string $reason,
        string $action,
    ): void {
        DB::transaction(function () use ($request, $user, $status, $reason, $action): void {
            $target = User::query()->lockForUpdate()->findOrFail($user->id);

            if (! $target->isVerificationPending()) {
                throw ValidationException::withMessages([
                    'verification' => 'Status verifikasi warga tidak dapat diubah.',
                ]);
            }

            $before = $target->verification_status;
            $target->verification_status = $status;
            $target->verification_rejected_reason = $reason;
            $target->verification_reviewed_at = now();
            $target->verified_by_id = $request->user()->id;
            $target->save();

            $this->recordAudit($request, $target, $action, [
                'before' => ['verification_status' => $before->value],
                'after' => [
                    'verification_status' => $target->verification_status->value,
                    'reason' => $reason,
                ],
            ]);
        });
    }

    private function recordAudit(Request $request, User $target, string $action, array $changes): void
    {
        StaffAudit::create([
            'actor_id' => $request->user()->id,
            'target_user_id' => $target->id,
            'action' => $action,
            'changes' => $changes,
        ]);
    }
}
