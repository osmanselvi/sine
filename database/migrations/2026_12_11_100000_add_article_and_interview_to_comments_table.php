<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Allow comments to target articles and interviews while keeping
     * review comments backward compatible.
     */
    public function up(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->foreignId('review_id')->nullable()->change();
            $table->foreignId('article_id')->nullable()->after('review_id')->constrained()->cascadeOnDelete();
            $table->foreignId('interview_id')->nullable()->after('article_id')->constrained()->cascadeOnDelete();
            $table->index(['article_id', 'parent_id']);
            $table->index(['interview_id', 'parent_id']);
        });
    }

    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropIndex(['article_id', 'parent_id']);
            $table->dropIndex(['interview_id', 'parent_id']);
            $table->dropConstrainedForeignId('article_id');
            $table->dropConstrainedForeignId('interview_id');
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->foreignId('review_id')->nullable(false)->change();
        });
    }
};
