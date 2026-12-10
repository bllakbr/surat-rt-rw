<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('letter_types', function (Blueprint $table) {
            $table->string('slug')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('template_body')->nullable();
            $table->json('additional_fields')->nullable();
            $table->json('required_attachments')->nullable();
        });

        Schema::table('letter_requests', function (Blueprint $table) {
            $table->json('additional_data')->nullable();
            $table->json('attachments')->nullable();
        });

        $usedSlugs = [];

        foreach (DB::table('letter_types')->orderBy('id')->get(['id', 'name']) as $letterType) {
            $baseSlug = Str::slug($letterType->name) ?: 'jenis-surat';
            $slug = $baseSlug;
            $suffix = 2;

            while (in_array($slug, $usedSlugs, true)) {
                $slug = $baseSlug.'-'.$suffix;
                $suffix++;
            }

            $usedSlugs[] = $slug;

            DB::table('letter_types')
                ->where('id', $letterType->id)
                ->update(['slug' => $slug]);
        }

        Schema::table('letter_types', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('letter_requests', function (Blueprint $table) {
            $table->dropColumn(['additional_data', 'attachments']);
        });

        Schema::table('letter_types', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn([
                'slug',
                'is_active',
                'template_body',
                'additional_fields',
                'required_attachments',
            ]);
        });
    }
};
