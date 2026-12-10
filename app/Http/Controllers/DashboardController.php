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
            $stats = $this->adminStats();

            $recentRequests = LetterRequest::query()
                ->select(['id', 'user_id', 'letter_type_id', 'created_at', 'status', 'letter_number'])
                ->with([
                    'user:id,name,rt,rw',
                    'letterType:id,name',
                ])
                ->latest()
                ->take(5)
                ->get();

            return view('dashboard', compact('stats', 'recentRequests'));
        }

        // Warga
        $stats = $this->wargaStats($user->id);

        $recentRequests = LetterRequest::query()
            ->select(['id', 'user_id', 'letter_type_id', 'created_at', 'status', 'letter_number', 'purpose'])
            ->with('letterType:id,name')
            ->where('user_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard', compact('stats', 'recentRequests'));
    }

    private function adminStats(): array
    {
        $letterStats = LetterRequest::query()
            ->selectRaw(
                'count(*) as total,
                sum(case when status = ? then 1 else 0 end) as diajukan,
                sum(case when status = ? then 1 else 0 end) as diverifikasi,
                sum(case when status = ? then 1 else 0 end) as disetujui,
                sum(case when status = ? then 1 else 0 end) as ditolak',
                [
                    LetterRequest::STATUS_DIAJUKAN,
                    LetterRequest::STATUS_DIVERIFIKASI,
                    LetterRequest::STATUS_DISETUJUI,
                    LetterRequest::STATUS_DITOLAK,
                ]
            )
            ->selectSub(
                User::query()
                    ->where('role', User::ROLE_WARGA)
                    ->selectRaw('count(*)'),
                'total_warga',
            )
            ->selectSub(
                LetterType::query()
                    ->where('is_active', true)
                    ->selectRaw('count(*)'),
                'total_jenis',
            )
            ->first();

        return [
            'total' => (int) ($letterStats->total ?? 0),
            'diajukan' => (int) ($letterStats->diajukan ?? 0),
            'diverifikasi' => (int) ($letterStats->diverifikasi ?? 0),
            'disetujui' => (int) ($letterStats->disetujui ?? 0),
            'ditolak' => (int) ($letterStats->ditolak ?? 0),
            'total_warga' => (int) $letterStats->total_warga,
            'total_jenis' => (int) $letterStats->total_jenis,
        ];
    }

    private function wargaStats(int $userId): array
    {
        $letterStats = LetterRequest::query()
            ->where('user_id', $userId)
            ->selectRaw(
                'count(*) as total,
                sum(case when status = ? then 1 else 0 end) as diajukan,
                sum(case when status = ? then 1 else 0 end) as diverifikasi,
                sum(case when status = ? then 1 else 0 end) as disetujui,
                sum(case when status = ? then 1 else 0 end) as ditolak',
                [
                    LetterRequest::STATUS_DIAJUKAN,
                    LetterRequest::STATUS_DIVERIFIKASI,
                    LetterRequest::STATUS_DISETUJUI,
                    LetterRequest::STATUS_DITOLAK,
                ]
            )
            ->first();

        return [
            'total' => (int) ($letterStats->total ?? 0),
            'diajukan' => (int) ($letterStats->diajukan ?? 0),
            'diverifikasi' => (int) ($letterStats->diverifikasi ?? 0),
            'disetujui' => (int) ($letterStats->disetujui ?? 0),
            'ditolak' => (int) ($letterStats->ditolak ?? 0),
        ];
    }
}
