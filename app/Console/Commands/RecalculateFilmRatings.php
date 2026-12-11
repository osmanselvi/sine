<?php

namespace App\Console\Commands;

use App\Models\Film;
use Illuminate\Console\Command;

class RecalculateFilmRatings extends Command
{
    protected $signature = 'cinema:recalculate-ratings';

    protected $description = 'Tüm filmlerin ağırlıklı puanını (weighted_rating) yeniden hesaplar';

    public function handle(): int
    {
        $updated = 0;

        Film::query()->chunkById(100, function ($films) use (&$updated) {
            foreach ($films as $film) {
                $film->recalculateWeightedRating();
                $updated++;
            }
        });

        $this->info("Ağırlıklı puan güncellendi: {$updated} film.");

        return self::SUCCESS;
    }
}
