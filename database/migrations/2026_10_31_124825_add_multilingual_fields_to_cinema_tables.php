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
        Schema::table('films', function (Blueprint $table) {
            $table->string('original_title')->nullable()->after('title');
            $table->string('original_language', 10)->default('en')->after('original_title');
            $table->unsignedBigInteger('tmdb_id')->nullable()->after('id');
            $table->json('translations')->nullable()->after('trailer_url');
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->string('language', 10)->default('tr')->after('contains_spoiler');
            $table->json('translations')->nullable()->after('language');
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->string('language', 10)->default('tr')->after('content');
            $table->json('translations')->nullable()->after('language');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropColumn(['language', 'translations']);
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn(['language', 'translations']);
        });

        Schema::table('films', function (Blueprint $table) {
            $table->dropColumn(['original_title', 'original_language', 'tmdb_id', 'translations']);
        });
    }
};
