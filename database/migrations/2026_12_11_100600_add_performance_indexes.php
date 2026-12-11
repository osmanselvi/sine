<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('films', function (Blueprint $table) {
            $table->index(['status', 'year'], 'films_status_year_index');
            $table->index(['status', 'weighted_rating'], 'films_status_weighted_index');
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->index(['film_id', 'status'], 'reviews_film_status_index');
            $table->index(['user_id', 'status'], 'reviews_user_status_index');
        });

        Schema::table('articles', function (Blueprint $table) {
            $table->index(['status', 'published_at'], 'articles_status_published_index');
        });

        Schema::table('interviews', function (Blueprint $table) {
            $table->index(['status', 'published_at'], 'interviews_status_published_index');
        });

        Schema::table('people', function (Blueprint $table) {
            $table->index('name', 'people_name_index');
        });

        Schema::table('film_awards', function (Blueprint $table) {
            $table->index(['festival_name', 'year'], 'film_awards_festival_year_index');
        });

        if (Schema::hasTable('user_follows')) {
            Schema::table('user_follows', function (Blueprint $table) {
                $table->index('following_id', 'user_follows_following_index');
            });
        }

        if (Schema::hasTable('collections')) {
            Schema::table('collections', function (Blueprint $table) {
                $table->index('user_id', 'collections_user_index');
            });
        }
    }

    public function down(): void
    {
        Schema::table('films', function (Blueprint $table) {
            $table->dropIndex('films_status_year_index');
            $table->dropIndex('films_status_weighted_index');
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->dropIndex('reviews_film_status_index');
            $table->dropIndex('reviews_user_status_index');
        });

        Schema::table('articles', function (Blueprint $table) {
            $table->dropIndex('articles_status_published_index');
        });

        Schema::table('interviews', function (Blueprint $table) {
            $table->dropIndex('interviews_status_published_index');
        });

        Schema::table('people', function (Blueprint $table) {
            $table->dropIndex('people_name_index');
        });

        Schema::table('film_awards', function (Blueprint $table) {
            $table->dropIndex('film_awards_festival_year_index');
        });

        if (Schema::hasTable('user_follows')) {
            Schema::table('user_follows', function (Blueprint $table) {
                $table->dropIndex('user_follows_following_index');
            });
        }

        if (Schema::hasTable('collections')) {
            Schema::table('collections', function (Blueprint $table) {
                $table->dropIndex('collections_user_index');
            });
        }
    }
};
