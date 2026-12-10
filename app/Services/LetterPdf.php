<?php

namespace App\Services;

use App\Models\LetterRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DompdfDocument;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class LetterPdf
{
    public function download(LetterRequest $letterRequest): Response
    {
        return $this->makePdf($letterRequest)->download($this->filename($letterRequest));
    }

    public function preview(LetterRequest $letterRequest): Response
    {
        return $this->makePdf($letterRequest)->stream($this->filename($letterRequest));
    }

    private function makePdf(LetterRequest $letterRequest): DompdfDocument
    {
        $letterRequest->loadMissing(['user', 'letterType']);

        return Pdf::loadView('letters.template', compact('letterRequest'));
    }

    private function filename(LetterRequest $letterRequest): string
    {
        $letterType = Str::slug($letterRequest->letterType->name);
        $letterNumber = str_replace('/', '-', $letterRequest->letter_number ?? 'tanpa-nomor');
        $letterNumber = preg_replace('/[^A-Za-z0-9-]+/', '-', $letterNumber);

        if (! is_string($letterNumber)) {
            throw new \RuntimeException('Unable to create a safe letter PDF filename.');
        }

        $letterNumber = Str::lower(trim($letterNumber, '-'));
        $letterNumber = $letterNumber !== '' ? $letterNumber : 'tanpa-nomor';

        return 'surat-'.$letterType.'-'.$letterNumber.'.pdf';
    }
}
