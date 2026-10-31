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
            if (! Schema::hasColumn('films', 'status')) {
                $table->string('status', 20)->default('approved')->after('trailer_url')->index();
            }
            if (! Schema::hasColumn('films', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('films', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            }
        });

        Schema::table('reviews', function (Blueprint $table) {
            if (! Schema::hasColumn('reviews', 'status')) {
                $table->string('status', 20)->default('approved')->after('rating')->index();
            }
        });

        if (! Schema::hasTable('interviews')) {
            Schema::create('interviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('film_id')->constrained('films')->cascadeOnDelete();
                $table->foreignId('person_id')->nullable()->constrained('people')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title');
                $table->string('slug')->unique();
                $table->string('interviewee_name');
                $table->string('interviewee_role', 50)->default('yonetmen'); // yonetmen, oyuncu, yapimci
                $table->text('excerpt')->nullable();
                $table->longText('content');
                $table->string('video_url')->nullable();
                $table->string('status', 20)->default('approved')->index(); // pending, approved, rejected
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('articles')) {
            Schema::create('articles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('film_id')->nullable()->constrained('films')->nullOnDelete();
                $table->string('title');
                $table->string('slug')->unique();
                $table->string('category', 100)->default('Sinema Yazısı');
                $table->text('excerpt')->nullable();
                $table->longText('content');
                $table->string('cover_image')->nullable();
                $table->unsignedInteger('reading_time')->default(5);
                $table->string('status', 20)->default('approved')->index(); // pending, approved, rejected
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('articles');
        Schema::dropIfExists('interviews');

        Schema::table('reviews', function (Blueprint $table) {
            if (Schema::hasColumn('reviews', 'status')) {
                $table->dropColumn('status');
            }
        });

        Schema::table('films', function (Blueprint $table) {
            if (Schema::hasColumn('films', 'approved_by')) {
                $table->dropConstrainedForeignId('approved_by');
            }
            if (Schema::hasColumn('films', 'created_by')) {
                $table->dropConstrainedForeignId('created_by');
            }
            if (Schema::hasColumn('films', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};
