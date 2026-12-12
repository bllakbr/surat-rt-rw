<?php

namespace App\Services;

use App\Models\LetterRequest;
use App\Models\RtRwSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DompdfDocument;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class LetterPdf
{
    public function __construct(private LetterVerificationQr $verificationQr) {}

    public function download(LetterRequest $letterRequest): Response
    {
        return $this->privateResponse(
            $this->makePdf($letterRequest)->download($this->filename($letterRequest)),
        );
    }

    public function preview(LetterRequest $letterRequest): Response
    {
        return $this->privateResponse(
            $this->makePdf($letterRequest)->stream($this->filename($letterRequest)),
        );
    }

    private function makePdf(LetterRequest $letterRequest): DompdfDocument
    {
        if ($letterRequest->verification_token === null) {
            $letterRequest = DB::transaction(function () use ($letterRequest): LetterRequest {
                $letterRequest = LetterRequest::query()
                    ->lockForUpdate()
                    ->findOrFail($letterRequest->getKey());
                $letterRequest->loadMissing('letterType');
                $letterRequest->ensureVerificationMetadata();
                $letterRequest->save();

                return $letterRequest;
            });
        }

        $letterRequest->loadMissing(['user', 'letterType']);
        $settings = RtRwSetting::current();
        $images = [
            'logo' => $this->imageDataUri($settings->logo_path),
            'signature' => $this->imageDataUri($settings->signature_path),
            'stamp' => $this->imageDataUri($settings->stamp_path),
            'verification_qr' => $this->verificationQr->dataUri($letterRequest),
        ];
        $verificationUrl = route('verification.show', [
            'verificationToken' => $letterRequest->verification_token,
        ]);

        return Pdf::loadView('letters.template', compact(
            'letterRequest',
            'settings',
            'images',
            'verificationUrl',
        ));
    }

    private function filename(LetterRequest $letterRequest): string
    {
        $letterType = Str::slug($letterRequest->letterType->name);
        $letterNumber = str_replace('/', '-', $letterRequest->letter_number ?? 'tanpa-nomor');
        $letterNumber = preg_replace('/[^A-Za-z0-9-]+/', '-', $letterNumber);

        if (! is_string($letterNumber)) {
            throw new RuntimeException('Unable to create a safe letter PDF filename.');
        }

        $letterNumber = Str::lower(trim($letterNumber, '-'));
        $letterNumber = $letterNumber !== '' ? $letterNumber : 'tanpa-nomor';

        return 'surat-'.$letterType.'-'.$letterNumber.'.pdf';
    }

    private function imageDataUri(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        $disk = Storage::disk(UploadStorage::disk());

        if (! $disk->exists($path)) {
            throw new RuntimeException("The configured letter image {$path} does not exist.");
        }

        $mimeType = $disk->mimeType($path);
        $contents = $disk->get($path);

        if (! is_string($mimeType) || $contents === null) {
            throw new RuntimeException("Unable to read the configured letter image {$path}.");
        }

        return 'data:'.$mimeType.';base64,'.base64_encode($contents);
    }

    private function privateResponse(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');

        return $response;
    }
}
