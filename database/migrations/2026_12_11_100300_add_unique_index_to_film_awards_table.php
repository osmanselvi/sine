<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('film_awards')) {
            return;
        }

        // Mevcut çift kayıtları temizle (en düşük id korunur).
        $duplicates = DB::table('film_awards')
            ->select('film_id', 'festival_name', 'award_name', 'year', 'result')
            ->groupBy('film_id', 'festival_name', 'award_name', 'year', 'result')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            $ids = DB::table('film_awards')
                ->where('film_id', $duplicate->film_id)
                ->where('festival_name', $duplicate->festival_name)
                ->where('award_name', $duplicate->award_name)
                ->where('year', $duplicate->year)
                ->where('result', $duplicate->result)
                ->orderBy('id')
                ->pluck('id')
                ->all();

            array_shift($ids);
            DB::table('film_awards')->whereIn('id', $ids)->delete();
        }

        Schema::table('film_awards', function (Blueprint $table) {
            $table->unique(
                ['film_id', 'festival_name', 'award_name', 'year', 'result'],
                'film_awards_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('film_awards', function (Blueprint $table) {
            $table->dropUnique('film_awards_unique');
        });
    }
};
