<?php

namespace App\Services;

use App\Models\LetterRequest;
use App\Models\RtRwSetting;
use Illuminate\Support\Facades\DB;

class LetterNumberGenerator
{
    public function generate(LetterRequest $letterRequest): string
    {
        return DB::transaction(function () use ($letterRequest): string {
            $settings = RtRwSetting::current();
            $letterRequest->loadMissing('user');

            $rt = $settings->exists ? $settings->rt_name : $letterRequest->user?->rt;
            $rw = $settings->exists ? $settings->rw_name : $letterRequest->user?->rw;
            $year = now()->year;

            return self::format(
                $settings->letter_number_format,
                $this->nextSequence($year),
                $rt ?: '01',
                $rw ?: '01',
                $year,
            );
        });
    }

    public static function isValidFormat(string $format): bool
    {
        preg_match_all('/\{([^{}]+)\}/', $format, $matches);
        $tokens = $matches[1] ?? [];
        $hasSequenceToken = false;

        if ($tokens === []) {
            return false;
        }

        foreach ($tokens as $token) {
            if (! preg_match('/^(?:urut(?::(?:[1-9]|[1-9]\d))?|rt|rw|bulan_romawi|tahun)$/', $token)) {
                return false;
            }

            if ($token === 'urut' || str_starts_with($token, 'urut:')) {
                $hasSequenceToken = true;
            }
        }

        $remaining = preg_replace('/\{[^{}]+\}/', '', $format);

        return $hasSequenceToken
            && ! str_contains((string) $remaining, '{')
            && ! str_contains((string) $remaining, '}')
            && strlen(self::format($format, 999999, '01', '01', 9999)) <= 50;
    }

    private function nextSequence(int $year): int
    {
        $existingCount = DB::table('letter_requests')
            ->whereYear('approved_at', $year)
            ->whereNotNull('letter_number')
            ->count();

        DB::table('letter_number_counters')->insertOrIgnore([
            'year' => $year,
            'last_number' => $existingCount,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $counter = DB::table('letter_number_counters')
            ->where('year', $year)
            ->lockForUpdate()
            ->first();

        if ($counter === null) {
            throw new \RuntimeException("Unable to initialize the letter number counter for {$year}.");
        }

        DB::table('letter_number_counters')
            ->where('year', $year)
            ->increment('last_number', 1, ['updated_at' => now()]);

        return (int) $counter->last_number + 1;
    }

    private static function format(
        string $format,
        int $sequence,
        string $rt,
        string $rw,
        int $year,
    ): string {
        $romanMonths = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];

        return preg_replace_callback('/\{([^{}]+)\}/', function (array $matches) use (
            $sequence,
            $rt,
            $rw,
            $year,
            $romanMonths,
        ): string {
            $token = $matches[1];

            if ($token === 'urut') {
                return str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
            }

            if (str_starts_with($token, 'urut:')) {
                $width = (int) substr($token, 5);

                return str_pad((string) $sequence, $width, '0', STR_PAD_LEFT);
            }

            return match ($token) {
                'rt' => $rt,
                'rw' => $rw,
                'bulan_romawi' => $romanMonths[now()->month] ?? 'I',
                'tahun' => (string) $year,
                default => $matches[0],
            };
        }, $format) ?? $format;
    }
}
