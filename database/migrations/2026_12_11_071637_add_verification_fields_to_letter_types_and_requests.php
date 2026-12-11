<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letter_types', function (Blueprint $table) {
            $table->unsignedSmallInteger('validity_days')->nullable()->default(30);
        });

        Schema::table('letter_requests', function (Blueprint $table) {
            $table->uuid('verification_token')->nullable()->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->text('revocation_reason')->nullable();
            $table->foreignId('revoked_by_id')->nullable()->constrained('users')->nullOnDelete();
        });

        $validityDaysByType = DB::table('letter_types')
            ->pluck('validity_days', 'id');

        DB::table('letter_requests')
            ->where('status', 'disetujui')
            ->whereNull('verification_token')
            ->orderBy('id')
            ->eachById(function (object $letterRequest) use ($validityDaysByType): void {
                $validityDays = $validityDaysByType->get($letterRequest->letter_type_id);
                $approvedAt = $letterRequest->approved_at
                    ? new DateTimeImmutable($letterRequest->approved_at)
                    : new DateTimeImmutable;

                DB::table('letter_requests')
                    ->where('id', $letterRequest->id)
                    ->update([
                        'verification_token' => (string) Str::uuid(),
                        'expires_at' => is_numeric($validityDays)
                            ? $approvedAt->modify("+{$validityDays} days")
                            : null,
                    ]);
            });
    }

    public function down(): void
    {
        Schema::table('letter_requests', function (Blueprint $table) {
            $table->dropForeign(['revoked_by_id']);
            $table->dropUnique(['verification_token']);
            $table->dropColumn([
                'verification_token',
                'expires_at',
                'revoked_at',
                'revocation_reason',
                'revoked_by_id',
            ]);
        });

        Schema::table('letter_types', function (Blueprint $table) {
            $table->dropColumn('validity_days');
        });
    }
};
