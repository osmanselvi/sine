<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('moderation_logs', function (Blueprint $table) {
            $table->id();
            $table->morphs('moderatable');
            $table->foreignId('moderator_id')->constrained('users')->cascadeOnDelete();
            $table->string('action', 20); // submitted, approved, rejected
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['moderatable_type', 'moderatable_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moderation_logs');
    }
};
