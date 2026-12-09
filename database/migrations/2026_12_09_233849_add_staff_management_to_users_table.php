<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('position', 100)->nullable()->after('role');
            $table->boolean('is_active')->default(true)->after('position');
            $table->boolean('is_super_admin')->default(false)->after('is_active');
            $table->timestamp('last_login_at')->nullable()->after('is_super_admin');
        });

        Schema::create('admin_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invited_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('staff_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);
            $table->json('changes')->nullable();
            $table->timestamps();
            $table->index(['target_user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_audits');
        Schema::dropIfExists('admin_invitations');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['position', 'is_active', 'is_super_admin', 'last_login_at']);
        });
    }
};
