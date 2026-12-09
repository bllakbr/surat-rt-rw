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
        Schema::table('letter_requests', function (Blueprint $table) {
            $table->index(['user_id', 'status', 'created_at'], 'letter_requests_user_status_created_index');
            $table->index(['status', 'created_at'], 'letter_requests_status_created_index');
            $table->index(['letter_type_id', 'created_at'], 'letter_requests_type_created_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('letter_requests', function (Blueprint $table) {
            $table->dropIndex('letter_requests_user_status_created_index');
            $table->dropIndex('letter_requests_status_created_index');
            $table->dropIndex('letter_requests_type_created_index');
        });
    }
};
