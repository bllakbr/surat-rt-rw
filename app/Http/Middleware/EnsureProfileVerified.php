<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileVerified
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->isVerified()) {
            $message = 'Profil Anda belum terverifikasi. Lengkapi data profil agar dapat mengajukan surat.';

            if ($request->expectsJson() || ! $request->acceptsHtml()) {
                abort(Response::HTTP_FORBIDDEN, $message);
            }

            return redirect()
                ->to('/profile')
                ->with('error', $message);
        }

        return $next($request);
    }
}
