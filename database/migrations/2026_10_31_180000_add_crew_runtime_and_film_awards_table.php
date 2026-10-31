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
            if (! Schema::hasColumn('films', 'runtime')) {
                $table->unsignedSmallInteger('runtime')->nullable()->after('year');
            }
            if (! Schema::hasColumn('films', 'writer')) {
                $table->string('writer')->nullable()->after('director');
            }
            if (! Schema::hasColumn('films', 'cinematographer')) {
                $table->string('cinematographer')->nullable()->after('writer');
            }
            if (! Schema::hasColumn('films', 'composer')) {
                $table->string('composer')->nullable()->after('cinematographer');
            }
        });

        if (! Schema::hasTable('film_awards')) {
            Schema::create('film_awards', function (Blueprint $table) {
                $table->id();
                $table->foreignId('film_id')->constrained('films')->cascadeOnDelete();
                $table->foreignId('person_id')->nullable()->constrained('people')->nullOnDelete();
                $table->string('festival_name', 150);
                $table->string('award_name', 200);
                $table->unsignedSmallInteger('year');
                $table->string('result', 30)->default('winner')->index(); // winner, nominee, official_selection
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('film_awards');

        Schema::table('films', function (Blueprint $table) {
            foreach (['runtime', 'writer', 'cinematographer', 'composer'] as $col) {
                if (Schema::hasColumn('films', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
