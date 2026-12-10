<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitLetterRequest;
use App\Models\LetterRequest;
use App\Models\LetterType;
use Aws\Exception\AwsException;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class LetterRequestController extends Controller
{
    public function index(Request $request)
    {
        $query = LetterRequest::with('letterType')
            ->where('user_id', $request->user()->id)
            ->latest();

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('letter_number', 'ilike', "%{$search}%")
                    ->orWhere('purpose', 'ilike', "%{$search}%");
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

    public function create(Request $request)
    {
        Gate::authorize('create', LetterRequest::class);

        if ($redirect = $this->redirectIfProfileIncomplete($request)) {
            return $redirect;
        }

        $letterTypes = LetterType::where('is_active', true)->orderBy('name')->get();

        return view('warga.letter-requests.create', compact('letterTypes'));
    }

    public function store(SubmitLetterRequest $request)
    {
        Gate::authorize('create', LetterRequest::class);

        if ($redirect = $this->redirectIfProfileIncomplete($request)) {
            return $redirect;
        }

        $data = $request->validated();
        $data['additional_data'] = $data['additional_data'] ?? [];
        $attachmentWarning = null;
        $storedTypeAttachments = $this->storeTypeAttachments($request);

        if ($storedTypeAttachments !== []) {
            $data['attachments'] = $storedTypeAttachments;
        }

        $attachment = $request->file('attachment');
        $hasAttachment = $request->hasFile('attachment');

        if ($hasAttachment) {
            try {
                $attachmentPath = $attachment->store('attachments');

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
            DB::transaction(function () use ($request, $data) {
                $letterRequest = new LetterRequest($data);
                $letterRequest->user_id = $request->user()->id;
                $letterRequest->status = LetterRequest::STATUS_DIAJUKAN;
                $letterRequest->save();

                // forceCreate: kolom log diisi langsung oleh sistem, bukan dari form
                $letterRequest->requestLogs()->forceCreate([
                    'user_id' => $request->user()->id,
                    'status' => LetterRequest::STATUS_DIAJUKAN,
                    'note' => null,
                ]);
            });
        } catch (Throwable $e) {
            // Transaksi gagal: hapus lampiran yang sudah terlanjur tersimpan
            Log::warning('Warga letter request transaction failed after attachment storage', [
                'exception_class' => $e::class,
                'aws_error_code' => $this->awsErrorCode($e),
            ]);

            if (! empty($data['attachment'])) {
                Storage::delete($data['attachment']);
            }

            foreach ($storedTypeAttachments as $path) {
                Storage::delete($path);
            }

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

    public function update(SubmitLetterRequest $request, LetterRequest $letterRequest)
    {
        Gate::authorize('update', $letterRequest);

        $data = $request->validated();
        $data['additional_data'] = $data['additional_data'] ?? [];
        $attachment = $request->file('attachment');
        $attachmentWarning = null;
        $newTypeAttachments = $this->storeTypeAttachments($request);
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
                $attachmentPath = $attachment->store('attachments');
            } catch (Throwable $e) {
                Log::warning('Warga letter request attachment replacement failed', [
                    'exception_class' => $e::class,
                    'aws_error_code' => $this->awsErrorCode($e),
                ]);

                foreach ($newTypeAttachments as $path) {
                    Storage::delete($path);
                }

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
        }

        try {
            $letterRequest->fill($data)->save();
        } catch (Throwable $e) {
            foreach ($newTypeAttachments as $path) {
                Storage::delete($path);
            }

            if ($newAttachmentPath !== null) {
                Storage::delete($newAttachmentPath);
            }

            throw $e;
        }

        if ($newAttachmentPath !== null && $previousAttachment) {
            Storage::delete($previousAttachment);
        }

        foreach ($replacedTypeAttachments as $path) {
            Storage::delete($path);
        }

        foreach ($removedTypeAttachments as $path) {
            Storage::delete($path);
        }

        $redirect = redirect()
            ->route('warga.letter-requests.show', $letterRequest)
            ->with('success', 'Pengajuan berhasil diperbarui.');

        if ($attachmentWarning) {
            $redirect->with('warning', $attachmentWarning);
        }

        return $redirect;
    }

    public function destroy(LetterRequest $letterRequest)
    {
        Gate::authorize('delete', $letterRequest);

        if ($letterRequest->attachment) {
            Storage::delete($letterRequest->attachment);
        }

        foreach ($letterRequest->attachments ?? [] as $path) {
            Storage::delete($path);
        }

        $letterRequest->delete();

        return redirect()
            ->route('warga.letter-requests.index')
            ->with('success', 'Pengajuan berhasil dihapus.');
    }

    public function attachment(LetterRequest $letterRequest, ?string $attachmentKey = null)
    {
        Gate::authorize('view', $letterRequest);

        $attachmentPath = $attachmentKey === null
            ? $letterRequest->attachment
            : ($letterRequest->attachments[$attachmentKey] ?? null);

        abort_unless(
            $attachmentPath && Storage::exists($attachmentPath),
            404
        );

        return Storage::download($attachmentPath);
    }

    public function pdf(LetterRequest $letterRequest)
    {
        Gate::authorize('print', $letterRequest);

        $letterRequest->load(['user', 'letterType']);

        $filename = 'surat-'.Str::slug($letterRequest->letterType->name).'-'.str_replace('/', '-', $letterRequest->letter_number).'.pdf';

        $pdf = Pdf::loadView('letters.template', compact('letterRequest'));

        return $pdf->stream($filename);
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
                $path = $file->store('attachments');

                if ($path === false) {
                    throw new \RuntimeException('Attachment storage returned false.');
                }

                $storedPaths[$key] = $path;
            } catch (Throwable $exception) {
                foreach ($storedPaths as $storedPath) {
                    Storage::delete($storedPath);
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
