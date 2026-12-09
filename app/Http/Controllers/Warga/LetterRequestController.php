<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitLetterRequest;
use App\Models\LetterRequest;
use App\Models\LetterType;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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

        if ($request->hasFile('attachment')) {
            try {
                $data['attachment'] = $request->file('attachment')->store('attachments');
            } catch (Throwable $e) {
                unset($data['attachment']);
                $attachmentWarning = 'Lampiran belum dapat disimpan, tetapi pengajuan tetap berhasil dikirim.';

                report($e);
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

        // Lampiran hanya diganti kalau warga memilih file baru
        unset($data['attachment']);

        if ($request->hasFile('attachment')) {
            if ($letterRequest->attachment) {
                Storage::delete($letterRequest->attachment);
            }
            $data['attachment'] = $request->file('attachment')->store('attachments');
        }

        $letterRequest->fill($data)->save();

        return redirect()
            ->route('warga.letter-requests.show', $letterRequest)
            ->with('success', 'Pengajuan berhasil diperbarui.');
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
}
