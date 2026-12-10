<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('letter_requests')
            ->where('status', 'diverifikasi')
            ->update(['status' => 'sedang_ditinjau']);

        DB::table('request_logs')
            ->where('status', 'diverifikasi')
            ->update(['status' => 'sedang_ditinjau']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('letter_requests')
            ->where('status', 'sedang_ditinjau')
            ->update(['status' => 'diverifikasi']);

        DB::table('request_logs')
            ->where('status', 'sedang_ditinjau')
            ->update(['status' => 'diverifikasi']);

        // Status baru tidak memiliki padanan satu-satu pada alur lama.
        DB::table('letter_requests')
            ->where('status', 'perlu_perbaikan')
            ->update(['status' => 'diverifikasi']);
        DB::table('letter_requests')
            ->where('status', 'selesai')
            ->update(['status' => 'disetujui']);
        DB::table('letter_requests')
            ->where('status', 'dibatalkan')
            ->update(['status' => 'diajukan']);

        DB::table('request_logs')
            ->where('status', 'perlu_perbaikan')
            ->update(['status' => 'diverifikasi']);
        DB::table('request_logs')
            ->where('status', 'selesai')
            ->update(['status' => 'disetujui']);
        DB::table('request_logs')
            ->where('status', 'dibatalkan')
            ->update(['status' => 'diajukan']);
    }
};
