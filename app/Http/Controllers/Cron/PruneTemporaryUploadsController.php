<?php

namespace App\Http\Controllers\Cron;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class PruneTemporaryUploadsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = config('services.vercel.cron_secret');

        abort_unless(
            is_string($secret)
                && $secret !== ''
                && hash_equals($secret, (string) $request->bearerToken()),
            404,
        );

        $exitCode = Artisan::call('uploads:prune', ['--limit' => 100]);

        abort_if($exitCode !== 0, 500);

        return response()->json(['output' => trim(Artisan::output())]);
    }
}
