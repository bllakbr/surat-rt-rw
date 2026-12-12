<?php

namespace App\Http\Controllers\Warga;

use App\Enums\LetterRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateTemporaryUploadRequest;
use App\Http\Requests\SubmitLetterRequest;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\TemporaryUpload;
use App\Models\User;
use App\Services\LetterPdf;
use App\Services\LetterRequestNotifier;
use App\Services\TemporaryUploadManager;
use App\Services\UploadStorage;
use App\Services\UploadStorageUnavailableException;
use Aws\Exception\AwsException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class LetterRequestController extends Controller
{
    public function index(Request $request)
    {
        $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';
        $query = LetterRequest::query()
            ->select([
                'id',
                'user_id',
                'letter_type_id',
                'created_at',
                'purpose',
                'status',
                'letter_number',
            ])
            ->with('letterType:id,name')
            ->where('user_id', $request->user()->id);

        if ($request->input('sort') === 'date') {
            $query->orderBy('created_at', $direction)->orderBy('id', $direction);
        } else {
            $query->latest();
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $searchLower = Str::lower($search);
            $query->where(function ($q) use ($searchLower) {
                $q->whereRaw('LOWER(letter_number) LIKE ?', ["%{$searchLower}%"])
                    ->orWhereRaw('LOWER(purpose) LIKE ?', ["%{$searchLower}%"]);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('letter_type_id')) {
            $query->where('letter_type_id', $request->input('letter_type_id'));
        }

        $letterRequests = $query->paginate(10)->withQueryString();
        $letterTypes = LetterType::where('is_active', true)->orderBy('name')->get();

        return view('warga.letter-requests.index', compact('letterRequests', 'letterTypes'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfCannotCreate($request)) {
            return $redirect;
        }

        Gate::authorize('create', LetterRequest::class);

        $letterTypes = LetterType::where('is_active', true)->orderBy('name')->get();

        return view('warga.letter-requests.create', compact('letterTypes'));
    }

    public function uploadUrl(
        CreateTemporaryUploadRequest $request,
        TemporaryUploadManager $temporaryUploads,
    ): JsonResponse {
        $data = $request->validated();
        $user = $request->user();
        $letterRequest = null;

        if (! $user->isProfileComplete()) {
            throw ValidationException::withMessages([
                'profile' => 'Lengkapi profil sebelum mengunggah lampiran.',
            ]);
        }

        if (filled($data['letter_request_id'] ?? null)) {
            $letterRequest = LetterRequest::query()
                ->where('user_id', $user->id)
                ->findOrFail($data['letter_request_id']);

            Gate::authorize('update', $letterRequest);
        } else {
            Gate::authorize('create', LetterRequest::class);
        }

        $letterType = LetterType::findOrFail($data['letter_type_id']);
        $isExistingInactiveType = $letterRequest !== null
            && $letterRequest->letter_type_id === $letterType->id;

        if (! $letterType->is_active && ! $isExistingInactiveType) {
            throw ValidationException::withMessages([
                'letter_type_id' => 'Jenis surat tersebut sedang tidak aktif.',
            ]);
        }

        $allowedKeys = array_column($letterType->required_attachments ?? [], 'key');

        if (
            $data['attachment_key'] !== 'attachment'
            && ! in_array($data['attachment_key'], $allowedKeys, true)
        ) {
            throw ValidationException::withMessages([
                'attachment_key' => 'Jenis lampiran tidak sesuai dengan jenis surat.',
            ]);
        }

        return response()->json(
            $temporaryUploads->createSignedUpload(
                $user,
                $data['attachment_key'],
                $data['mime_type'],
                (int) $data['byte_size'],
            );
        } catch (UploadStorageUnavailableException) {
            return response()->json([
                'message' => 'Unggahan sementara belum tersedia. Silakan coba lagi nanti.',
            ], 503);
        }

        return response()->json($upload);
    }

    public function store(
        SubmitLetterRequest $request,
        TemporaryUploadManager $temporaryUploads,
        LetterRequestNotifier $notifier,
    ) {
        Gate::authorize('create', LetterRequest::class);

        if ($redirect = $this->redirectIfProfileIncomplete($request)) {
            return $redirect;
        }

        $data = $request->validated();
        $letterType = LetterType::findOrFail($data['letter_type_id']);
        $directUploads = $this->prepareDirectUploads(
            $request->user(),
            $letterType,
            $data['uploaded_attachment'] ?? null,
            $data['uploaded_attachments'] ?? [],
            $temporaryUploads,
        );
        unset($data['uploaded_attachment'], $data['uploaded_attachments']);
        $data['additional_data'] = $data['additional_data'] ?? [];
        $attachmentWarning = null;
        try {
            $storedTypeAttachments = array_merge(
                $directUploads['paths']['attachments'] ?? [],
                $this->storeTypeAttachments($request),
            );
        } catch (Throwable $exception) {
            $temporaryUploads->deletePermanentFiles(
                $this->flattenDirectPaths($directUploads['paths']),
            );

            throw $exception;
        }

        if ($storedTypeAttachments !== []) {
            $data['attachments'] = $storedTypeAttachments;
        }

        if (isset($directUploads['paths']['attachment'])) {
            $data['attachment'] = $directUploads['paths']['attachment'];
        }

        $attachment = $request->file('attachment');
        $hasAttachment = $request->hasFile('attachment');

        if ($hasAttachment) {
            try {
                $attachmentPath = $attachment->store('attachments', UploadStorage::disk());

                if ($attachmentPath === false) {
                    unset($data['attachment']);
                    $attachmentWarning = 'Lampiran belum dapat disimpan, tetapi pengajuan tetap berhasil dikirim.';

                    Log::warning('Warga letter request attachment storage returned false', [
                        'exception_class' => null,
                        'aws_error_code' => null,
                    ]);
                } else {
                    $data['attachment'] = $attachmentPath;
                }
            } catch (Throwable $e) {
                unset($data['attachment']);
                $attachmentWarning = 'Lampiran belum dapat disimpan, tetapi pengajuan tetap berhasil dikirim.';

                Log::warning('Warga letter request attachment storage failed', [
                    'exception_class' => $e::class,
                    'aws_error_code' => $this->awsErrorCode($e),
                ]);
            }
        }

        try {
            $letterRequest = DB::transaction(function () use ($request, $data, $directUploads) {
                $this->claimTemporaryUploads($directUploads['uploads']);

                $letterRequest = new LetterRequest($data);
                $letterRequest->user_id = $request->user()->id;
                $letterRequest->status = LetterRequestStatus::Diajukan;
                $letterRequest->save();

                // forceCreate: kolom log diisi langsung oleh sistem, bukan dari form
                $letterRequest->requestLogs()->forceCreate([
                    'user_id' => $request->user()->id,
                    'status' => LetterRequestStatus::Diajukan,
                    'note' => null,
                ]);

                return $letterRequest;
            });

            $notifier->notifySubmitted($letterRequest);
        } catch (Throwable $e) {
            // Transaksi gagal: hapus lampiran yang sudah terlanjur tersimpan
            Log::warning('Warga letter request transaction failed after attachment storage', [
                'exception_class' => $e::class,
                'aws_error_code' => $this->awsErrorCode($e),
            ]);

            if (! empty($data['attachment'])) {
                Storage::disk(UploadStorage::disk())->delete($data['attachment']);
            }

            foreach ($storedTypeAttachments as $path) {
                Storage::disk(UploadStorage::disk())->delete($path);
            }

            $temporaryUploads->deletePermanentFiles(
                $this->flattenDirectPaths($directUploads['paths']),
            );

            throw $e;
        }

        $redirect = redirect()
            ->route('warga.letter-requests.index')
            ->with('success', 'Pengajuan surat berhasil dikirim.');

        if ($attachmentWarning) {
            $redirect->with('warning', $attachmentWarning);
        }

        return $redirect;
    }

    public function show(LetterRequest $letterRequest)
    {
        Gate::authorize('view', $letterRequest);

        $letterRequest->load([
            'letterType',
            'requestLogs' => fn ($query) => $query->with('user')->oldest('id'),
        ]);

        return view('warga.letter-requests.show', compact('letterRequest'));
    }

    public function edit(LetterRequest $letterRequest)
    {
        Gate::authorize('update', $letterRequest);

        $letterTypes = $this->letterTypes($letterRequest);

        return view('warga.letter-requests.edit', compact('letterRequest', 'letterTypes'));
    }

    public function update(
        SubmitLetterRequest $request,
        LetterRequest $letterRequest,
        TemporaryUploadManager $temporaryUploads,
        LetterRequestNotifier $notifier,
    ) {
        Gate::authorize('update', $letterRequest);

        $data = $request->validated();
        $letterType = LetterType::findOrFail($data['letter_type_id']);
        $directUploads = $this->prepareDirectUploads(
            $request->user(),
            $letterType,
            $data['uploaded_attachment'] ?? null,
            $data['uploaded_attachments'] ?? [],
            $temporaryUploads,
        );
        unset($data['uploaded_attachment'], $data['uploaded_attachments']);
        $data['additional_data'] = $data['additional_data'] ?? [];
        $attachment = $request->file('attachment');
        $attachmentWarning = null;
        try {
            $newTypeAttachments = array_merge(
                $directUploads['paths']['attachments'] ?? [],
                $this->storeTypeAttachments($request),
            );
        } catch (Throwable $exception) {
            $temporaryUploads->deletePermanentFiles(
                $this->flattenDirectPaths($directUploads['paths']),
            );

            throw $exception;
        }
        $previousTypeAttachments = (int) $data['letter_type_id'] === $letterRequest->letter_type_id
            ? ($letterRequest->attachments ?? [])
            : [];
        $removedTypeAttachments = (int) $data['letter_type_id'] === $letterRequest->letter_type_id
            ? []
            : ($letterRequest->attachments ?? []);
        $previousAttachment = $letterRequest->attachment;
        $replacedTypeAttachments = [];

        foreach ($newTypeAttachments as $key => $path) {
            if (filled($previousTypeAttachments[$key] ?? null)) {
                $replacedTypeAttachments[] = $previousTypeAttachments[$key];
            }
        }

        $data['attachments'] = array_merge($previousTypeAttachments, $newTypeAttachments);

        // Lampiran hanya diganti kalau warga memilih file baru
        unset($data['attachment']);
        $newAttachmentPath = null;

        if ($request->hasFile('attachment')) {
            try {
                $attachmentPath = $attachment->store('attachments', UploadStorage::disk());
            } catch (Throwable $e) {
                Log::warning('Warga letter request attachment replacement failed', [
                    'exception_class' => $e::class,
                    'aws_error_code' => $this->awsErrorCode($e),
                ]);

                foreach ($newTypeAttachments as $path) {
                    Storage::disk(UploadStorage::disk())->delete($path);
                }

                $temporaryUploads->deletePermanentFiles(
                    $this->flattenDirectPaths($directUploads['paths']),
                );

                throw $e;
            }

            if ($attachmentPath === false) {
                $attachmentWarning = 'Lampiran belum dapat disimpan, tetapi pengajuan tetap berhasil diperbarui.';

                Log::warning('Warga letter request attachment replacement returned false', [
                    'exception_class' => null,
                    'aws_error_code' => null,
                ]);
            } else {
                $newAttachmentPath = $attachmentPath;
                $data['attachment'] = $attachmentPath;
            }
        } elseif (isset($directUploads['paths']['attachment'])) {
            $newAttachmentPath = $directUploads['paths']['attachment'];
            $data['attachment'] = $newAttachmentPath;
        }

        try {
            $notificationRequired = DB::transaction(function () use ($request, $letterRequest, $data, $directUploads): bool {
                $this->claimTemporaryUploads($directUploads['uploads']);

                $lockedRequest = LetterRequest::query()
                    ->lockForUpdate()
                    ->findOrFail($letterRequest->id);

                if (! $lockedRequest->status->canBeEditedByWarga()) {
                    throw ValidationException::withMessages([
                        'status' => 'Pengajuan ini tidak dapat diubah pada status saat ini.',
                    ]);
                }

                $isResubmission = $lockedRequest->status === LetterRequestStatus::PerluPerbaikan;
                $lockedRequest->fill($data);

                if ($isResubmission) {
                    $lockedRequest->status = LetterRequestStatus::Diajukan;
                    $lockedRequest->admin_note = null;
                }

                $lockedRequest->save();

                if ($isResubmission) {
                    $lockedRequest->requestLogs()->forceCreate([
                        'user_id' => $request->user()->id,
                        'status' => LetterRequestStatus::Diajukan,
                        'note' => 'Pengajuan diperbaiki dan dikirim ulang oleh warga.',
                    ]);
                }

                return $isResubmission;
            });

            if ($notificationRequired) {
                $notifier->notifySubmitted($letterRequest->fresh());
            }
        } catch (Throwable $e) {
            foreach ($newTypeAttachments as $path) {
                Storage::disk(UploadStorage::disk())->delete($path);
            }

            if ($newAttachmentPath !== null) {
                Storage::disk(UploadStorage::disk())->delete($newAttachmentPath);
            }

            $temporaryUploads->deletePermanentFiles(
                $this->flattenDirectPaths($directUploads['paths']),
            );

            throw $e;
        }

        if ($newAttachmentPath !== null && $previousAttachment) {
            Storage::disk(UploadStorage::disk())->delete($previousAttachment);
        }

        foreach ($replacedTypeAttachments as $path) {
            Storage::disk(UploadStorage::disk())->delete($path);
        }

        foreach ($removedTypeAttachments as $path) {
            Storage::disk(UploadStorage::disk())->delete($path);
        }

        $redirect = redirect()
            ->route('warga.letter-requests.show', $letterRequest)
            ->with('success', 'Pengajuan berhasil diperbarui.');

        if ($attachmentWarning) {
            $redirect->with('warning', $attachmentWarning);
        }

        return $redirect;
    }

    public function cancel(Request $request, LetterRequest $letterRequest)
    {
        Gate::authorize('cancel', $letterRequest);

        DB::transaction(function () use ($request, $letterRequest) {
            $letterRequest = LetterRequest::query()
                ->lockForUpdate()
                ->findOrFail($letterRequest->id);

            if (! $letterRequest->canTransitionTo(LetterRequestStatus::Dibatalkan)) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan ini tidak dapat dibatalkan pada status saat ini.',
                ]);
            }

            $letterRequest->status = LetterRequestStatus::Dibatalkan;
            $letterRequest->save();
            $letterRequest->requestLogs()->forceCreate([
                'user_id' => $request->user()->id,
                'status' => LetterRequestStatus::Dibatalkan,
                'note' => null,
            ]);
        });

        return redirect()
            ->route('warga.letter-requests.index')
            ->with('success', 'Pengajuan berhasil dibatalkan.');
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

    private function redirectIfProfileIncomplete(Request $request)
    {
        if (! $request->user()->isProfileComplete()) {
            return redirect()
                ->route('profile.edit')
                ->with('error', 'Lengkapi profil Anda (NIK, no HP, alamat, RT, RW) sebelum mengajukan surat.');
        }

        return null;
    }

    private function redirectIfCannotCreate(Request $request): ?RedirectResponse
    {
        if ($redirect = $this->redirectIfProfileIncomplete($request)) {
            return $redirect;
        }

        $user = $request->user();

        if (! $user->hasVerifiedEmail()) {
            return redirect()
                ->route('verification.notice')
                ->with('error', 'Verifikasi email Anda sebelum mengajukan surat.');
        }

        if (! $user->isVerified()) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'Akun Anda belum terverifikasi oleh pengurus. Tunggu proses verifikasi sebelum mengajukan surat.');
        }

        return null;
    }

    /**
     * @param  array<string, string>  $attachmentTokens
     * @return array{
     *     paths: array{attachment?: string, attachments: array<string, string>},
     *     uploads: Collection<int, TemporaryUpload>
     * }
     */
    private function prepareDirectUploads(
        User $user,
        LetterType $letterType,
        ?string $attachmentToken,
        array $attachmentTokens,
        TemporaryUploadManager $temporaryUploads,
    ): array {
        $paths = ['attachments' => []];
        $uploads = [];

        try {
            if ($attachmentToken !== null) {
                $upload = $temporaryUploads->findPendingUpload($user, $attachmentToken, 'attachment');
                $paths['attachment'] = $temporaryUploads->promote($upload);
                $uploads[] = $upload;
            }

            $allowedKeys = array_column($letterType->required_attachments ?? [], 'key');

            foreach ($attachmentTokens as $key => $token) {
                if (! filled($token)) {
                    continue;
                }

                if (! in_array($key, $allowedKeys, true)) {
                    throw ValidationException::withMessages([
                        'uploaded_attachments.'.$key => 'Jenis lampiran tidak sesuai dengan jenis surat.',
                    ]);
                }

                $upload = $temporaryUploads->findPendingUpload($user, $token, $key);
                $paths['attachments'][$key] = $temporaryUploads->promote($upload);
                $uploads[] = $upload;
            }
        } catch (Throwable $exception) {
            $temporaryUploads->deletePermanentFiles($this->flattenDirectPaths($paths));

            throw $exception;
        }

        return [
            'paths' => $paths,
            'uploads' => new Collection($uploads),
        ];
    }

    /**
     * @param  array{attachment?: string, attachments: array<string, string>}  $paths
     * @return array<int, string>
     */
    private function flattenDirectPaths(array $paths): array
    {
        $files = array_values($paths['attachments']);

        if (isset($paths['attachment'])) {
            $files[] = $paths['attachment'];
        }

        return $files;
    }

    /**
     * @param  Collection<int, TemporaryUpload>  $uploads
     */
    private function claimTemporaryUploads(Collection $uploads): void
    {
        if ($uploads->isEmpty()) {
            return;
        }

        $pendingUploads = TemporaryUpload::query()
            ->whereKey($uploads->modelKeys())
            ->whereNull('claimed_at')
            ->where('expires_at', '>', now())
            ->lockForUpdate()
            ->get();

        if ($pendingUploads->count() !== $uploads->count()) {
            throw ValidationException::withMessages([
                'attachments' => 'Unggahan kedaluwarsa atau sudah digunakan. Pilih file kembali.',
            ]);
        }

        foreach ($pendingUploads as $upload) {
            $upload->claimed_at = now();
            $upload->save();
        }
    }

    private function letterTypes(?LetterRequest $letterRequest = null): Collection
    {
        return LetterType::query()
            ->where(function ($query) use ($letterRequest) {
                $query->where('is_active', true);

                if ($letterRequest !== null) {
                    $query->orWhereKey($letterRequest->letter_type_id);
                }
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array<string, string>
     */
    private function storeTypeAttachments(Request $request): array
    {
        $uploadedFiles = $request->file('attachments', []);
        $storedPaths = [];

        foreach ($uploadedFiles as $key => $file) {
            if ($file === null) {
                continue;
            }

            try {
                $path = $file->store('attachments', UploadStorage::disk());

                if ($path === false) {
                    throw new \RuntimeException('Attachment storage returned false.');
                }

                $storedPaths[$key] = $path;
            } catch (Throwable $exception) {
                foreach ($storedPaths as $storedPath) {
                    Storage::disk(UploadStorage::disk())->delete($storedPath);
                }

                Log::warning('Warga letter request required attachment storage failed', [
                    'exception_class' => $exception::class,
                    'attachment_key' => $key,
                    'aws_error_code' => $this->awsErrorCode($exception),
                ]);

                throw ValidationException::withMessages([
                    'attachments.'.$key => 'Lampiran wajib belum dapat disimpan. Silakan coba lagi.',
                ]);
            }
        }

        return $storedPaths;
    }

    private function awsErrorCode(Throwable $exception): ?string
    {
        for ($current = $exception; $current !== null; $current = $current->getPrevious()) {
            if ($current instanceof AwsException) {
                return $current->getAwsErrorCode();
            }
        }

        return null;
    }
}
