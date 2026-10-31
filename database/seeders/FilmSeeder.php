<?php

namespace Database\Seeders;

use App\Models\Film;
use Illuminate\Database\Seeder;

class FilmSeeder extends Seeder
{
    /**
     * Run the database seeds with real cinema masterpieces and multilingual metadata.
     */
    public function run(): void
    {
        $jsonPath = database_path('seeders/real_films.json');
        if (! file_exists($jsonPath)) {
            return;
        }

        $films = json_decode(file_get_contents($jsonPath), true) ?: [];

        foreach ($films as $filmData) {
            Film::where('tmdb_id', $filmData['tmdb_id'])
                ->where('slug', '!=', $filmData['slug'])
                ->delete();

            Film::updateOrCreate(
                ['slug' => $filmData['slug']],
                $filmData
            );
        }
    }
}
