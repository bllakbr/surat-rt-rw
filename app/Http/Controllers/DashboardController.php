<?php

namespace App\Http\Controllers;

use App\Enums\LetterRequestStatus;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\RtRwSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            $stats = $this->adminStats();
            $actionQueue = $this->adminActionQueue();

            $recentRequests = LetterRequest::query()
                ->select(['id', 'user_id', 'letter_type_id', 'created_at', 'status', 'letter_number'])
                ->with([
                    'user:id,name,rt,rw',
                    'letterType:id,name',
                ])
                ->latest()
                ->take(5)
                ->get();

            return view('dashboard', compact('stats', 'actionQueue', 'recentRequests'));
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
        $settings = RtRwSetting::current();

        $letterStats = LetterRequest::query()
            ->selectRaw(
                'count(*) as total,
                sum(case when status = ? then 1 else 0 end) as diajukan,
                sum(case when status = ? then 1 else 0 end) as sedang_ditinjau,
                sum(case when status = ? then 1 else 0 end) as perlu_perbaikan,
                sum(case when status in (?, ?) then 1 else 0 end) as perlu_tindakan,
                sum(case when status = ? then 1 else 0 end) as disetujui,
                sum(case when status = ? then 1 else 0 end) as selesai,
                sum(case when status = ? then 1 else 0 end) as ditolak,
                sum(case when status = ? then 1 else 0 end) as dibatalkan',
                [
                    LetterRequestStatus::Diajukan->value,
                    LetterRequestStatus::SedangDitinjau->value,
                    LetterRequestStatus::PerluPerbaikan->value,
                    LetterRequestStatus::Diajukan->value,
                    LetterRequestStatus::SedangDitinjau->value,
                    LetterRequestStatus::Disetujui->value,
                    LetterRequestStatus::Selesai->value,
                    LetterRequestStatus::Ditolak->value,
                    LetterRequestStatus::Dibatalkan->value,
                ]
            )
            ->whereHas('user', function ($query) use ($settings): void {
                $query->where('rt', User::normalizeRtRw($settings->rt_name))
                    ->where('rw', User::normalizeRtRw($settings->rw_name));
            })
            ->selectSub(
                User::query()
                    ->where('role', User::ROLE_WARGA)
                    ->where('rt', User::normalizeRtRw($settings->rt_name))
                    ->where('rw', User::normalizeRtRw($settings->rw_name))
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
            'sedang_ditinjau' => (int) ($letterStats->sedang_ditinjau ?? 0),
            'perlu_perbaikan' => (int) ($letterStats->perlu_perbaikan ?? 0),
            'perlu_tindakan' => (int) ($letterStats->perlu_tindakan ?? 0),
            'disetujui' => (int) ($letterStats->disetujui ?? 0),
            'selesai' => (int) ($letterStats->selesai ?? 0),
            'ditolak' => (int) ($letterStats->ditolak ?? 0),
            'dibatalkan' => (int) ($letterStats->dibatalkan ?? 0),
            'total_warga' => (int) $letterStats->total_warga,
            'total_jenis' => (int) $letterStats->total_jenis,
        ];
    }

    /**
     * @return Collection<int, LetterRequest>
     */
    private function adminActionQueue(): Collection
    {
        $settings = RtRwSetting::current();

        return LetterRequest::query()
            ->select(['id', 'user_id', 'letter_type_id', 'created_at', 'status'])
            ->with([
                'user:id,name,rt,rw',
                'letterType:id,name',
            ])
            ->whereIn('status', [
                LetterRequestStatus::Diajukan,
                LetterRequestStatus::SedangDitinjau,
            ])
            ->whereHas('user', function ($query) use ($settings): void {
                $query->where('rt', User::normalizeRtRw($settings->rt_name))
                    ->where('rw', User::normalizeRtRw($settings->rw_name));
            })
            ->oldest()
            ->take(5)
            ->get();
    }

    private function wargaStats(int $userId): array
    {
        $letterStats = LetterRequest::query()
            ->where('user_id', $userId)
            ->selectRaw(
                'count(*) as total,
                sum(case when status = ? then 1 else 0 end) as diajukan,
                sum(case when status = ? then 1 else 0 end) as sedang_ditinjau,
                sum(case when status = ? then 1 else 0 end) as perlu_perbaikan,
                sum(case when status = ? then 1 else 0 end) as disetujui,
                sum(case when status = ? then 1 else 0 end) as selesai,
                sum(case when status = ? then 1 else 0 end) as ditolak,
                sum(case when status = ? then 1 else 0 end) as dibatalkan',
                [
                    LetterRequestStatus::Diajukan->value,
                    LetterRequestStatus::SedangDitinjau->value,
                    LetterRequestStatus::PerluPerbaikan->value,
                    LetterRequestStatus::Disetujui->value,
                    LetterRequestStatus::Selesai->value,
                    LetterRequestStatus::Ditolak->value,
                    LetterRequestStatus::Dibatalkan->value,
                ]
            )
            ->first();

        return [
            'total' => (int) ($letterStats->total ?? 0),
            'diajukan' => (int) ($letterStats->diajukan ?? 0),
            'sedang_ditinjau' => (int) ($letterStats->sedang_ditinjau ?? 0),
            'perlu_perbaikan' => (int) ($letterStats->perlu_perbaikan ?? 0),
            'disetujui' => (int) ($letterStats->disetujui ?? 0),
            'selesai' => (int) ($letterStats->selesai ?? 0),
            'ditolak' => (int) ($letterStats->ditolak ?? 0),
            'dibatalkan' => (int) ($letterStats->dibatalkan ?? 0),
        ];
    }
}
