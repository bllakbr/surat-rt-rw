<?php

namespace App\Http\Controllers;

use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            $stats = [
                'total'        => LetterRequest::count(),
                'diajukan'     => LetterRequest::where('status', LetterRequest::STATUS_DIAJUKAN)->count(),
                'diverifikasi' => LetterRequest::where('status', LetterRequest::STATUS_DIVERIFIKASI)->count(),
                'disetujui'    => LetterRequest::where('status', LetterRequest::STATUS_DISETUJUI)->count(),
                'ditolak'      => LetterRequest::where('status', LetterRequest::STATUS_DITOLAK)->count(),
                'total_warga'  => User::where('role', User::ROLE_WARGA)->count(),
                'total_jenis'  => LetterType::count(),
            ];

            $recentRequests = LetterRequest::with(['user', 'letterType'])
                ->latest()
                ->take(5)
                ->get();

            return view('dashboard', compact('stats', 'recentRequests'));
        }

        // Warga
        $stats = [
            'total'        => LetterRequest::where('user_id', $user->id)->count(),
            'diajukan'     => LetterRequest::where('user_id', $user->id)->where('status', LetterRequest::STATUS_DIAJUKAN)->count(),
            'diverifikasi' => LetterRequest::where('user_id', $user->id)->where('status', LetterRequest::STATUS_DIVERIFIKASI)->count(),
            'disetujui'    => LetterRequest::where('user_id', $user->id)->where('status', LetterRequest::STATUS_DISETUJUI)->count(),
            'ditolak'      => LetterRequest::where('user_id', $user->id)->where('status', LetterRequest::STATUS_DITOLAK)->count(),
        ];

        $recentRequests = LetterRequest::with('letterType')
            ->where('user_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard', compact('stats', 'recentRequests'));
    }
}
