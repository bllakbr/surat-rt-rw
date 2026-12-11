<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('verification_status', 30)->default('belum_lengkap')->after('rw');
            $table->text('verification_rejected_reason')->nullable()->after('verification_status');
            $table->timestamp('verification_reviewed_at')->nullable()->after('verification_rejected_reason');
            $table->foreignId('verified_by_id')->nullable()->after('verification_reviewed_at')
                ->constrained('users')->nullOnDelete();
            $table->string('ktp_path')->nullable()->after('verified_by_id');
            $table->index(['role', 'rt', 'rw', 'verification_status'], 'users_resident_scope_index');
        });

        DB::table('users')
            ->where('role', 'warga')
            ->orderBy('id')
            ->chunkById(100, function ($users): void {
                foreach ($users as $user) {
                    $phone = $this->normalizePhone($user->no_hp);
                    $rt = $this->normalizeRtRw($user->rt);
                    $rw = $this->normalizeRtRw($user->rw);
                    $isComplete = preg_match(
                        '/^[0-9]{6}(?:0[1-9]|[12][0-9]|3[01]|4[01]|[56][0-9]|71)(?:0[1-9]|1[0-2])[0-9]{6}$/',
                        (string) $user->nik,
                    ) === 1
                        && preg_match('/^62[0-9]{9,13}$/', (string) $phone) === 1
                        && filled($user->alamat)
                        && preg_match('/^\d{1,3}$/', (string) $rt) === 1
                        && preg_match('/^\d{1,3}$/', (string) $rw) === 1;

                    DB::table('users')->where('id', $user->id)->update([
                        'no_hp' => $phone,
                        'rt' => $rt,
                        'rw' => $rw,
                        'verification_status' => $isComplete ? 'menunggu_verifikasi' : 'belum_lengkap',
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_resident_scope_index');
            $table->dropForeign(['verified_by_id']);
            $table->dropColumn([
                'verification_status',
                'verification_rejected_reason',
                'verification_reviewed_at',
                'verified_by_id',
                'ktp_path',
            ]);
        });
    }

    private function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $phone = preg_replace('/[\s()-]+/', '', trim($phone)) ?? '';

        if (str_starts_with($phone, '+62')) {
            return substr($phone, 1);
        }

        if (str_starts_with($phone, '0')) {
            return '62'.substr($phone, 1);
        }

        return $phone;
    }

    private function normalizeRtRw(?string $value): ?string
    {
        if ($value === null || ! preg_match('/^\d{1,3}$/', $value)) {
            return $value;
        }

        return str_pad($value, 3, '0', STR_PAD_LEFT);
    }
};
