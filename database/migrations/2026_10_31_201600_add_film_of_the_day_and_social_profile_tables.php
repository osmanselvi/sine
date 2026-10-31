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
            if (! Schema::hasColumn('films', 'backdrop_url')) {
                $table->string('backdrop_url')->nullable()->after('poster_url');
            }
            if (! Schema::hasColumn('films', 'is_film_of_the_day')) {
                $table->boolean('is_film_of_the_day')->default(false)->after('status')->index();
            }
            if (! Schema::hasColumn('films', 'curator_pitch')) {
                $table->text('curator_pitch')->nullable()->after('is_film_of_the_day');
            }
        });

        if (! Schema::hasTable('user_favorite_films')) {
            Schema::create('user_favorite_films', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('film_id')->constrained('films')->cascadeOnDelete();
                $table->unsignedTinyInteger('position')->default(1);
                $table->timestamps();

                $table->unique(['user_id', 'film_id']);
            });
        }

        if (! Schema::hasTable('user_follows')) {
            Schema::create('user_follows', function (Blueprint $table) {
                $table->id();
                $table->foreignId('follower_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('following_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['follower_id', 'following_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_follows');
        Schema::dropIfExists('user_favorite_films');

        Schema::table('films', function (Blueprint $table) {
            foreach (['backdrop_url', 'is_film_of_the_day', 'curator_pitch'] as $col) {
                if (Schema::hasColumn('films', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
