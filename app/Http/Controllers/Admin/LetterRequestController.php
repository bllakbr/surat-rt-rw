<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LetterRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RevokeLetterRequestRequest;
use App\Http\Requests\UpdateLetterStatusRequest;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\RtRwSetting;
use App\Models\User;
use App\Services\LetterNumberGenerator;
use App\Services\LetterPdf;
use App\Services\LetterRequestNotifier;
use App\Services\UploadStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LetterRequestController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', LetterRequest::class);

        $settings = RtRwSetting::current();
        $filteredQuery = LetterRequest::query()
            ->whereHas('user', function ($query) use ($settings): void {
                $query->where('rt', User::normalizeRtRw($settings->rt_name))
                    ->where('rw', User::normalizeRtRw($settings->rw_name));
            });

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $searchLower = Str::lower($search);
            $filteredQuery->where(function (Builder $query) use ($search, $searchLower): void {
                $query->whereRaw('LOWER(letter_number) LIKE ?', ["%{$searchLower}%"])
                    ->orWhereRaw('LOWER(purpose) LIKE ?', ["%{$searchLower}%"])
                    ->orWhereHas('user', function (Builder $userQuery) use ($search, $searchLower): void {
                        $userQuery->whereRaw('LOWER(name) LIKE ?', ["%{$searchLower}%"]);

                        if (preg_match('/^[0-9]{16}$/', $search) === 1) {
                            $userQuery->orWhere('nik_hash', User::hashNik($search));
                        }
                    });
            });
        }

        if ($request->filled('letter_type_id')) {
            $filteredQuery->where('letter_type_id', $request->input('letter_type_id'));
        }

        $needsActionCountQuery = (clone $filteredQuery)
            ->whereIn('status', [
                LetterRequestStatus::Diajukan,
                LetterRequestStatus::SedangDitinjau,
            ])
            ->selectRaw('COUNT(*) as request_count');
        $letterTypes = LetterType::query()
            ->crossJoinSub($needsActionCountQuery, 'needs_action_total')
            ->select([
                'letter_types.id',
                'letter_types.name',
                'needs_action_total.request_count as needs_action_count',
            ])
            ->orderBy('letter_types.name')
            ->get();
        $needsActionCount = (int) ($letterTypes->first()?->needs_action_count ?? 0);

        $query = $filteredQuery
            ->select(['id', 'user_id', 'letter_type_id', 'created_at', 'status', 'letter_number'])
            ->with([
                'user:id,name,rt,rw',
                'letterType:id,name',
            ]);

        if ($request->input('action') === 'needs_action') {
            $query->whereIn('status', [
                LetterRequestStatus::Diajukan,
                LetterRequestStatus::SedangDitinjau,
            ]);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';

        if ($request->input('sort') === 'date') {
            $query->orderBy('created_at', $direction)->orderBy('id', $direction);
        } else {
            $query->latest()->orderBy('id', 'desc');
        }

        $letterRequests = $query->paginate(10)->withQueryString();

        return view('admin.letter-requests.index', compact('letterRequests', 'letterTypes', 'needsActionCount'));
    }

    public function show(LetterRequest $letterRequest)
    {
        Gate::authorize('view', $letterRequest);

        $letterRequest->load([
            'user',
            'letterType',
            'requestLogs' => fn ($query) => $query->with('user')->oldest('id'),
        ]);

        return view('admin.letter-requests.show', compact('letterRequest'));
    }

    public function updateStatus(
        UpdateLetterStatusRequest $request,
        LetterRequest $letterRequest,
        LetterNumberGenerator $letterNumberGenerator,
        LetterRequestNotifier $notifier,
    ) {
        Gate::authorize('process', $letterRequest);

        $newStatus = LetterRequestStatus::from($request->validated('status'));
        $note = $request->validated('admin_note');

        $letterRequest = DB::transaction(function () use ($request, $letterRequest, $newStatus, $note, $letterNumberGenerator) {
            $letterRequest = LetterRequest::query()
                ->lockForUpdate()
                ->findOrFail($letterRequest->id);

            if (! $letterRequest->canTransitionTo($newStatus)) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan status tersebut tidak diizinkan.',
                ]);
            }

            // status & admin_note tidak ada di $fillable, jadi diisi manual
            $letterRequest->status = $newStatus;

            // Catatan lama dipertahankan kalau admin tidak menulis catatan baru
            if ($note !== null) {
                $letterRequest->admin_note = $note;
            }

            // Jika status disetujui, buat nomor surat dan waktu persetujuan otomatis
            if ($newStatus === LetterRequestStatus::Disetujui) {
                if (empty($letterRequest->letter_number)) {
                    $letterRequest->letter_number = $letterNumberGenerator->generate($letterRequest);
                }
                if (empty($letterRequest->approved_at)) {
                    $letterRequest->approved_at = now();
                }
                $letterRequest->ensureVerificationMetadata();
            }

            $letterRequest->save();

            // forceCreate: kolom log diisi langsung oleh sistem, bukan dari form
            $letterRequest->requestLogs()->forceCreate([
                'user_id' => $request->user()->id,
                'status' => $newStatus,
                'note' => $note,
            ]);

            return $letterRequest;
        });

        if (in_array($newStatus, [
            LetterRequestStatus::PerluPerbaikan,
            LetterRequestStatus::Disetujui,
            LetterRequestStatus::Ditolak,
        ], true)) {
            $notifier->notifyStatusChanged($letterRequest, $newStatus, $note);
        }

        return redirect()
            ->route('admin.letter-requests.show', $letterRequest)
            ->with('success', 'Status pengajuan berhasil diubah.');
    }

    public function revoke(
        RevokeLetterRequestRequest $request,
        LetterRequest $letterRequest,
    ): RedirectResponse {
        Gate::authorize('revoke', $letterRequest);

        DB::transaction(function () use ($request, $letterRequest): void {
            $letterRequest = LetterRequest::query()
                ->lockForUpdate()
                ->findOrFail($letterRequest->id);

            if ($letterRequest->revoked_at !== null) {
                throw ValidationException::withMessages([
                    'reason' => 'Surat ini sudah dicabut.',
                ]);
            }

            $letterRequest->revoked_at = now();
            $letterRequest->revocation_reason = $request->validated('reason');
            $letterRequest->revoked_by_id = $request->user()->id;
            $letterRequest->save();
        });

        return redirect()
            ->route('admin.letter-requests.show', $letterRequest)
            ->with('success', 'Surat berhasil dicabut.');
    }

    public function attachment(LetterRequest $letterRequest, ?string $attachmentKey = null)
    {
        Gate::authorize('view', $letterRequest);

        $attachmentPath = $attachmentKey === null
            ? $letterRequest->attachment
            : ($letterRequest->attachments[$attachmentKey] ?? null);

        abort_unless(
            $attachmentPath && Storage::disk(UploadStorage::disk())->exists($attachmentPath),
            404
        );

        $response = Storage::disk(UploadStorage::disk())->download($attachmentPath);
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');

        return $response;
    }

    public function pdf(LetterRequest $letterRequest, LetterPdf $letterPdf): Response
    {
        Gate::authorize('print', $letterRequest);

        return $letterPdf->download($letterRequest);
    }

    public function preview(LetterRequest $letterRequest, LetterPdf $letterPdf): Response
    {
        Gate::authorize('print', $letterRequest);

        return $letterPdf->preview($letterRequest);
    }
}
