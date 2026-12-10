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
        Schema::create('rt_rw_settings', function (Blueprint $table) {
            $table->id();
            $table->string('rt_name', 100);
            $table->string('rw_name', 100);
            $table->string('kelurahan', 150);
            $table->string('kecamatan', 150);
            $table->string('kota', 150);
            $table->string('provinsi', 150);
            $table->text('secretariat_address');
            $table->string('postal_code', 10);
            $table->string('whatsapp', 30);
            $table->string('rt_signer_name', 150);
            $table->string('rt_signer_position', 100);
            $table->string('rw_signer_name', 150)->nullable();
            $table->string('rw_signer_position', 100)->nullable();
            $table->string('signature_path')->nullable();
            $table->string('stamp_path')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('letter_number_format', 80);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rt_rw_settings');
    }
};
