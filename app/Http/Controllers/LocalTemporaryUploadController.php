<?php

namespace App\Http\Controllers;

use App\Services\TemporaryUploadManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class LocalTemporaryUploadController extends Controller
{
    public function __invoke(
        Request $request,
        string $token,
        TemporaryUploadManager $temporaryUploads,
    ): JsonResponse|Response {
        $contentLength = $request->server('CONTENT_LENGTH');

        if (is_numeric($contentLength) && (int) $contentLength > 2_097_152) {
            return response()->json([
                'message' => 'Ukuran file maksimal 2 MB.',
            ], 422);
        }

        try {
            $temporaryUploads->receiveLocalUpload(
                $request->user(),
                $token,
                $request->getContent(),
                is_numeric($contentLength) ? (int) $contentLength : null,
            );
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => 'Jenis atau ukuran file tidak valid. Pilih file kembali.',
                'errors' => $exception->errors(),
            ], 422);
        }

        return response()->noContent();
    }
}
