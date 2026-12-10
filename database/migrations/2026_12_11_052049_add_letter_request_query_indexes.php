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
            $table->index('created_at', 'letter_requests_created_at_index');
            $table->index(['user_id', 'created_at'], 'letter_requests_user_created_at_index');
            $table->index('approved_at', 'letter_requests_approved_at_index');
        });

        Schema::table('request_logs', function (Blueprint $table) {
            $table->index(['letter_request_id', 'id'], 'request_logs_letter_request_id_id_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('request_logs', function (Blueprint $table) {
            $table->dropIndex('request_logs_letter_request_id_id_index');
        });

        Schema::table('letter_requests', function (Blueprint $table) {
            $table->dropIndex('letter_requests_approved_at_index');
            $table->dropIndex('letter_requests_user_created_at_index');
            $table->dropIndex('letter_requests_created_at_index');
        });
    }
};
