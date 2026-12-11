<?php

namespace App\Http\Controllers\Cron;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class ProcessQueueController extends Controller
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

        $exitCode = Artisan::call('queue:work', [
            '--stop-when-empty' => true,
            '--max-time' => 45,
            '--timeout' => 40,
            '--tries' => 3,
        ]);

        abort_if($exitCode !== 0, 500);

        return response()->json(['output' => trim(Artisan::output())]);
    }
}
