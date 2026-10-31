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
            if (! Schema::hasColumn('users', 'is_admin')) {
                $table->boolean('is_admin')->default(false)->after('password');
            }
            if (! Schema::hasColumn('users', 'bio')) {
                $table->text('bio')->nullable()->after('is_admin');
            }
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->boolean('contains_spoiler')->default(false)->after('rating');
        });

        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('bio')->nullable();
            $table->string('photo_url')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('country')->nullable();
            $table->unsignedBigInteger('tmdb_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('film_person', function (Blueprint $table) {
            $table->id();
            $table->foreignId('film_id')->constrained('films')->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->string('department')->default('acting'); // directing, acting, writing, cinematography
            $table->string('character_name')->nullable();
            $table->unsignedInteger('billing_order')->default(0);
            $table->timestamps();

            $table->index(['film_id', 'department']);
            $table->index(['person_id', 'department']);
        });

        Schema::create('watchlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('film_id')->constrained('films')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'film_id']);
        });

        Schema::create('film_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('film_id')->constrained('films')->cascadeOnDelete();
            $table->date('watched_at')->nullable();
            $table->boolean('is_rewatch')->default(false);
            $table->boolean('liked')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'film_id']);
        });

        Schema::create('review_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('review_id')->constrained('reviews')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'review_id']);
        });

        Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_editorial')->default(false);
            $table->timestamps();
        });

        Schema::create('collection_film', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_id')->constrained('collections')->cascadeOnDelete();
            $table->foreignId('film_id')->constrained('films')->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->text('curator_note')->nullable();
            $table->timestamps();

            $table->unique(['collection_id', 'film_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('collection_film');
        Schema::dropIfExists('collections');
        Schema::dropIfExists('review_likes');
        Schema::dropIfExists('film_logs');
        Schema::dropIfExists('watchlists');
        Schema::dropIfExists('film_person');
        Schema::dropIfExists('people');

        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn('contains_spoiler');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_admin', 'bio']);
        });
    }
};
