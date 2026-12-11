<?php

namespace App\Console\Commands;

use App\Models\Person;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class EnrichPeopleFromTmdb extends Command
{
    protected $signature = 'cinema:enrich-people {--dry-run} {--force} {--limit=50}';

    protected $description = 'Kişi biyografi/fotoğraf/doğum/ülke bilgilerini TMDB veya fallback verisiyle doldurur';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');
        $limit = max(1, (int) $this->option('limit'));

        $fallback = $this->loadFallback();

        $people = $this->targetPeople($limit);

        $counts = ['bio' => 0, 'photo_url' => 0, 'birth_date' => 0, 'country' => 0];
        $skipped = 0;

        foreach ($people as $person) {
            $data = $this->fetchTmdbPerson($person) ?? $fallback[$person->name] ?? null;

            if ($data === null) {
                $skipped++;
                continue;
            }

            $updates = [];

            if (($force || blank($person->bio)) && filled($data['bio'] ?? null)) {
                $updates['bio'] = Str::limit(trim(strip_tags($data['bio'])), 5000, '');
                $counts['bio']++;
            }
            if (($force || blank($person->photo_url)) && filled($data['photo_url'] ?? null)) {
                $updates['photo_url'] = $data['photo_url'];
                $counts['photo_url']++;
            }
            if (($force || blank($person->birth_date)) && filled($data['birth_date'] ?? null)) {
                try {
                    $date = Carbon::parse($data['birth_date']);
                    if ($date->lt(now())) {
                        $updates['birth_date'] = $date->toDateString();
                        $counts['birth_date']++;
                    }
                } catch (\Throwable) {
                    // geçersiz tarih atlanır
                }
            }
            if (($force || blank($person->country)) && filled($data['country'] ?? null)) {
                $updates['country'] = $this->extractCountry((string) $data['country']);
                $counts['country']++;
            }

            if ($updates && ! $dryRun) {
                $person->forceFill($updates)->saveQuietly();
            }

            usleep(250000);
        }

        $this->info('Biyografi doldurulan: '.$counts['bio']);
        $this->info('Fotoğraf doldurulan: '.$counts['photo_url']);
        $this->info('Doğum tarihi: '.$counts['birth_date']);
        $this->info('Ülke: '.$counts['country']);
        $this->info('Atlanan: '.$skipped);
        if ($dryRun) {
            $this->warn('Dry-run modu: veritabanında değişiklik yapılmadı.');
        }

        return self::SUCCESS;
    }

    /**
     * Yönetmenler + öne çıkan oyuncular.
     */
    private function targetPeople(int $limit): \Illuminate\Support\Collection
    {
        $directorIds = Schema::hasTable('film_person')
            ? \DB::table('film_person')->where('department', 'directing')->distinct()->pluck('person_id')
            : collect();

        $fallbackIds = Person::query()
            ->whereIn('name', array_keys($this->loadFallback()))
            ->pluck('id');

        $actorIds = Schema::hasTable('film_person')
            ? \DB::table('film_person')
                ->selectRaw('person_id, COUNT(*) as cnt')
                ->where('department', 'acting')
                ->groupBy('person_id')
                ->havingRaw('COUNT(*) >= 2')
                ->orderByDesc('cnt')
                ->pluck('person_id')
            : collect();

        $priorityIds = $directorIds->merge($fallbackIds)->unique();
        $remaining = max(0, $limit - $priorityIds->count());
        $ids = $priorityIds->merge($actorIds->take($remaining))->unique();

        return Person::whereIn('people.id', $ids)->orderBy('name')->get();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchTmdbPerson(Person $person): ?array
    {
        if (! $person->tmdb_id || ! filled(config('services.tmdb_api_key'))) {
            return null;
        }

        try {
            $data = Cache::remember('tmdb-person-'.$person->tmdb_id, now()->addDay(), function () use ($person) {
                $response = Http::retry(2, 500)
                    ->timeout(15)
                    ->acceptJson()
                    ->get('https://api.themoviedb.org/3/person/'.$person->tmdb_id, [
                        'api_key' => config('services.tmdb_api_key'),
                        'language' => 'tr-TR',
                    ]);

                return $response->successful() ? $response->json() : null;
            });

            if (! is_array($data) || isset($data['status_code'])) {
                return null;
            }

            return [
                'bio' => $data['biography'] ?? null,
                'photo_url' => ! empty($data['profile_path']) ? 'https://image.tmdb.org/t/p/w500'.$data['profile_path'] : null,
                'birth_date' => $data['birthday'] ?? null,
                'country' => $data['place_of_birth'] ?? null,
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    private function extractCountry(string $place): string
    {
        $parts = array_filter(array_map('trim', explode(',', $place)));

        return $parts ? (string) end($parts) : trim($place);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function loadFallback(): array
    {
        $path = database_path('seeders/data/people-enrichment.json');
        if (! file_exists($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }
}
