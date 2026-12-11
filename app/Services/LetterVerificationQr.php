<?php

namespace App\Services;

use App\Models\LetterRequest;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use RuntimeException;

class LetterVerificationQr
{
    public function dataUri(LetterRequest $letterRequest): string
    {
        if ($letterRequest->verification_token === null) {
            throw new RuntimeException('Approved letters must have a verification token.');
        }

        $verificationUrl = route('verification.show', [
            'verificationToken' => $letterRequest->verification_token,
        ]);
        $result = (new Builder(writer: new PngWriter))->build(
            data: $verificationUrl,
            size: 180,
            margin: 8,
        );

        return 'data:image/png;base64,'.base64_encode($result->getString());
    }
}
