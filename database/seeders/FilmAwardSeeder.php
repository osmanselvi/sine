<?php

namespace Database\Seeders;

use App\Models\Film;
use App\Models\FilmAward;
use App\Models\Person;
use Illuminate\Database\Seeder;

class FilmAwardSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/film-awards.json');
        if (! file_exists($path)) {
            $this->command?->warn('film-awards.json bulunamadı.');

            return;
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        $records = $decoded['awards'] ?? [];

        $created = 0;
        $skipped = 0;

        foreach ($records as $record) {
            $film = Film::where('slug', $record['film_slug'] ?? '')->first();
            if (! $film) {
                $skipped++;
                continue;
            }

            $personId = null;
            if (! empty($record['person_name'])) {
                $personId = Person::findOrCreateByName($record['person_name'])->id;
            }

            FilmAward::updateOrCreate([
                'film_id' => $film->id,
                'festival_name' => $record['festival_name'],
                'award_name' => $record['award_name'],
                'year' => $record['year'],
                'result' => $record['result'],
            ], [
                'person_id' => $personId,
            ]);
            $created++;
        }

        $this->command?->info("FilmAwardSeeder: {$created} kayıt işlendi, {$skipped} atlandı (film bulunamadı).");
    }
}
