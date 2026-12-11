<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nik']);
            $table->text('nik')->nullable()->change();
            $table->char('nik_hash', 64)->nullable()->unique()->after('nik');
            $table->timestamp('privacy_accepted_at')->nullable()->after('nik_hash');
            $table->timestamp('terms_accepted_at')->nullable()->after('privacy_accepted_at');
            $table->timestamp('anonymized_at')->nullable()->after('terms_accepted_at');
        });

        $hmacKey = config('privacy.nik_hmac_key');

        if (! is_string($hmacKey) || $hmacKey === '') {
            throw new RuntimeException('NIK HMAC key is not configured.');
        }

        DB::table('users')
            ->whereNotNull('nik')
            ->orderBy('id')
            ->chunkById(100, function ($users) use ($hmacKey): void {
                foreach ($users as $user) {
                    DB::table('users')
                        ->where('id', $user->id)
                        ->update([
                            'nik' => Crypt::encryptString($user->nik),
                            'nik_hash' => hash_hmac('sha256', $user->nik, $hmacKey),
                        ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('users')
            ->whereNotNull('nik')
            ->orderBy('id')
            ->chunkById(100, function ($users): void {
                foreach ($users as $user) {
                    DB::table('users')
                        ->where('id', $user->id)
                        ->update(['nik' => Crypt::decryptString($user->nik)]);
                }
            });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nik_hash']);
            $table->dropColumn([
                'nik_hash',
                'privacy_accepted_at',
                'terms_accepted_at',
                'anonymized_at',
            ]);
            $table->string('nik', 16)->nullable()->change();
            $table->unique('nik');
        });
    }
};
