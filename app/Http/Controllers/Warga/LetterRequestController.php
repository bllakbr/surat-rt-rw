<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitLetterRequest;
use App\Models\LetterRequest;
use App\Models\LetterType;
use Aws\Exception\AwsException;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
        $letterTypes = LetterType::orderBy('name')->get();

        return view('warga.letter-requests.index', compact('letterRequests', 'letterTypes'));
    }

    public function create(Request $request)
    {
        Gate::authorize('create', LetterRequest::class);

        if ($redirect = $this->redirectIfProfileIncomplete($request)) {
            return $redirect;
        }

        $letterTypes = LetterType::orderBy('name')->get();

        return view('warga.letter-requests.create', compact('letterTypes'));
    }

    public function store(SubmitLetterRequest $request)
    {
        Gate::authorize('create', LetterRequest::class);

        if ($redirect = $this->redirectIfProfileIncomplete($request)) {
            return $redirect;
        }

        $data = $request->validated();
        $attachmentWarning = null;
        $attachment = $request->file('attachment');
        $hasAttachment = $request->hasFile('attachment');

        Log::warning('Warga letter request attachment diagnostics', [
            'attachment_has_file' => $hasAttachment,
            'attachment_size_bytes' => $attachment?->getSize(),
            'attachment_upload_error' => $attachment?->getError(),
            'default_disk' => config('filesystems.default'),
            's3_key_configured' => filled(config('filesystems.disks.s3.key')),
            's3_secret_configured' => filled(config('filesystems.disks.s3.secret')),
            'exception_class' => null,
            'aws_error_code' => null,
        ]);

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

        $letterTypes = $this->letterTypes();

        return view('warga.letter-requests.edit', compact('letterRequest', 'letterTypes'));
    }

    public function update(SubmitLetterRequest $request, LetterRequest $letterRequest)
    {
        Gate::authorize('update', $letterRequest);

        $data = $request->validated();
        $attachment = $request->file('attachment');
        $attachmentWarning = null;

        // Lampiran hanya diganti kalau warga memilih file baru
        unset($data['attachment']);

        if ($request->hasFile('attachment')) {
            try {
                $attachmentPath = $attachment->store('attachments');
            } catch (Throwable $e) {
                Log::warning('Warga letter request attachment replacement failed', [
                    'exception_class' => $e::class,
                    'aws_error_code' => $this->awsErrorCode($e),
                ]);

                throw $e;
            }

            if ($attachmentPath === false) {
                $attachmentWarning = 'Lampiran belum dapat disimpan, tetapi pengajuan tetap berhasil diperbarui.';

                Log::warning('Warga letter request attachment replacement returned false', [
                    'exception_class' => null,
                    'aws_error_code' => null,
                ]);
            } else {
                if ($letterRequest->attachment) {
                    Storage::delete($letterRequest->attachment);
                }

                $data['attachment'] = $attachmentPath;
            }
        } else {
            Log::warning('Warga letter request attachment omitted during update', [
                'exception_class' => null,
                'aws_error_code' => null,
            ]);
        }

        $letterRequest->fill($data)->save();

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

        $letterRequest->delete();

        return redirect()
            ->route('warga.letter-requests.index')
            ->with('success', 'Pengajuan berhasil dihapus.');
    }

    public function attachment(LetterRequest $letterRequest)
    {
        Gate::authorize('view', $letterRequest);

        abort_unless(
            $letterRequest->attachment && Storage::exists($letterRequest->attachment),
            404
        );

        return Storage::download($letterRequest->attachment);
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
