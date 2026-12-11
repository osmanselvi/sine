<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\Collection;
use App\Models\Film;
use App\Models\FilmAward;
use App\Models\Interview;
use App\Models\Person;
use App\Models\Review;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AuditCinemaData extends Command
{
    protected $signature = 'cinema:audit-data {--json}';

    protected $description = 'Sinema verisi doluluk oranlarını raporlar (read-only)';

    public function handle(): int
    {
        $data = $this->collect();

        if ($this->option('json')) {
            $this->line(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        $this->table(['Alan', 'Dolu / Toplam'], $this->rows($data['films'] + $data['people'] + $data['awards'] + $data['social']));

        $pivotRows = [];
        foreach ($data['pivots'] as $department => $pivot) {
            $pivotRows[] = [$department, $pivot['total']];
            $pivotRows[] = [$department.' (karakter adı)', $pivot['with_character_name']];
        }
        $this->table(['Departman', 'Kayıt'], $pivotRows);

        foreach ($data['suggestions'] as $suggestion) {
            $this->warn($suggestion);
        }

        return self::SUCCESS;
    }

    /**
     * @return array<string, mixed>
     */
    private function collect(): array
    {
        $filmsTotal = Film::count();
        $peopleTotal = Person::count();

        $pivots = [];
        foreach (['directing', 'writing', 'cinematography', 'music', 'acting'] as $department) {
            $rows = DB::table('film_person')->where('department', $department);
            $pivots[$department] = [
                'total' => (clone $rows)->count(),
                'with_character_name' => (clone $rows)->whereNotNull('character_name')->where('character_name', '<>', '')->count(),
            ];
        }

        $resultCounts = FilmAward::query()
            ->selectRaw('result, COUNT(*) as c')->groupBy('result')
            ->pluck('c', 'result')->all();

        $data = [
            'films' => [
                'total' => $filmsTotal,
                'writer' => Film::whereNotNull('writer')->where('writer', '<>', '')->count(),
                'cinematographer' => Film::whereNotNull('cinematographer')->where('cinematographer', '<>', '')->count(),
                'composer' => Film::whereNotNull('composer')->where('composer', '<>', '')->count(),
                'backdrop_url' => Film::whereNotNull('backdrop_url')->count(),
                'runtime' => Film::whereNotNull('runtime')->count(),
                'weighted_rating' => Film::whereNotNull('weighted_rating')->count(),
            ],
            'pivots' => $pivots,
            'people' => [
                'total' => $peopleTotal,
                'bio' => Person::whereNotNull('bio')->where('bio', '<>', '')->count(),
                'photo_url' => Person::whereNotNull('photo_url')->where('photo_url', '<>', '')->count(),
                'birth_date' => Person::whereNotNull('birth_date')->count(),
                'country' => Person::whereNotNull('country')->where('country', '<>', '')->count(),
            ],
            'awards' => [
                'total' => FilmAward::count(),
                'festivals' => FilmAward::distinct()->count('festival_name'),
                'films' => FilmAward::distinct()->count('film_id'),
                'winner' => $resultCounts['winner'] ?? 0,
                'nominee' => $resultCounts['nominee'] ?? 0,
                'official_selection' => $resultCounts['official_selection'] ?? 0,
            ],
            'social' => [
                'collections' => Collection::count(),
                'favorites' => DB::table('user_favorite_films')->count(),
                'follows' => DB::table('user_follows')->count(),
                'reviews' => Review::count(),
                'articles' => Article::count(),
                'interviews' => Interview::count(),
                'stills' => DB::table('film_stills')->count(),
            ],
        ];

        $data['suggestions'] = $this->suggestions($data);

        return $data;
    }

    /**
     * @return array<int, array{0: string, 1: string}>
     */
    private function rows(array $flat): array
    {
        $rows = [];
        foreach ($flat as $key => $value) {
            $rows[] = [$key, is_array($value) ? json_encode($value) : (string) $value];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    private function suggestions(array $data): array
    {
        $suggestions = [];
        $films = $data['films'];
        $people = $data['people'];
        $awards = $data['awards'];
        $social = $data['social'];

        if ($films['writer'] < $films['total']) {
            $missing = $films['total'] - $films['writer'];
            $suggestions[] = "{$films['total']} filmin {$missing}'inde writer eksik → `php artisan cinema:enrich-credits` çalıştır.";
        }
        if ($films['cinematographer'] < $films['total']) {
            $missing = $films['total'] - $films['cinematographer'];
            $suggestions[] = "{$films['total']} filmin {$missing}'inde cinematographer eksik → `php artisan cinema:enrich-credits` çalıştır.";
        }
        if ($films['composer'] < $films['total']) {
            $missing = $films['total'] - $films['composer'];
            $suggestions[] = "{$films['total']} filmin {$missing}'inde composer eksik → `php artisan cinema:enrich-credits` çalıştır.";
        }
        if ($people['bio'] < 40) {
            $suggestions[] = 'Kişi biyografileri eksik ('.$people['bio'].') → `php artisan cinema:enrich-people` çalıştır.';
        }
        if ($people['photo_url'] < 40) {
            $suggestions[] = 'Kişi fotoğrafları eksik ('.$people['photo_url'].') → `php artisan cinema:enrich-people` çalıştır.';
        }
        if ($awards['total'] < 30 || $awards['festivals'] < 5) {
            $suggestions[] = 'Ödül arşivi hedef altında ('.$awards['total'].' kayıt, '.$awards['festivals'].' festival) → `php artisan db:seed --class=FilmAwardSeeder` çalıştır.';
        }
        if ($social['follows'] < 10) {
            $suggestions[] = 'Takip (social graph) boş → `php artisan db:seed --class=DemoSocialSeeder` çalıştır (local/testing).';
        }

        return $suggestions;
    }
}
