<?php

namespace App\Console\Commands;

use App\Models\Film;
use App\Models\Person;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class EnrichFilmCreditsFromTmdb extends Command
{
    protected $signature = 'cinema:enrich-credits {--dry-run} {--force} {--film=}';

    protected $description = 'Film senarist/DoP/besteci ve karakter adı verilerini TMDB veya fallback ile doldurur';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');

        $fallback = $this->loadFallback();

        $films = Film::query()
            ->when($this->option('film'), fn ($q) => $q->where('slug', $this->option('film')))
            ->orderBy('title')
            ->get();

        $counts = ['writer' => 0, 'cinematographer' => 0, 'composer' => 0, 'cast' => 0];
        $skipped = 0;

        foreach ($films as $film) {
            $credits = $this->fetchTmdbCredits($film) ?? $fallback[$film->slug] ?? null;

            // TMDB alanı boşsa fallback değerini kullan; cast'te fallback karakter adları önceliklidir.
            if ($credits !== null && isset($fallback[$film->slug])) {
                foreach (['writer', 'cinematographer', 'composer'] as $field) {
                    if (blank($credits[$field] ?? null) && filled($fallback[$film->slug][$field] ?? null)) {
                        $credits[$field] = $fallback[$film->slug][$field];
                    }
                }
                if (! empty($fallback[$film->slug]['cast'] ?? [])) {
                    $credits['cast'] = $fallback[$film->slug]['cast'];
                }
            }

            if ($credits === null) {
                $skipped++;
                $this->warn("Atlandı (veri yok): {$film->slug}");
                continue;
            }

            $updates = [];
            foreach (['writer', 'cinematographer', 'composer'] as $field) {
                if (filled($credits[$field] ?? null) && ($force || blank($film->{$field}))) {
                    $updates[$field] = $credits[$field];
                    $counts[$field]++;
                }
            }

            if ($updates && ! $dryRun) {
                $film->forceFill($updates)->saveQuietly();
                $this->syncCrewPivots($film, $updates);
            }

            // Karakter adları: yalnızca mevcut acting pivotları güncellenir (yeni kişi/pivot üretilmez).
            if (! $dryRun) {
                $existingByName = [];
                foreach ($film->people()->wherePivot('department', 'acting')->get() as $pivotPerson) {
                    $existingByName[$this->normalizeName($pivotPerson->name)] = $pivotPerson;
                }

                foreach (($credits['cast'] ?? []) as $entry) {
                    $name = is_array($entry) ? ($entry['name'] ?? null) : null;
                    $character = is_array($entry) ? Str::limit(trim((string) ($entry['character'] ?? '')), 255, '') : '';
                    if (! $name || ! $character) {
                        continue;
                    }

                    $pivotPerson = $existingByName[$this->normalizeName($name)] ?? null;
                    if (! $pivotPerson) {
                        continue;
                    }

                    if ($force || blank($pivotPerson->pivot->character_name)) {
                        $film->people()
                            ->wherePivot('person_id', $pivotPerson->id)
                            ->wherePivot('department', 'acting')
                            ->updateExistingPivot($pivotPerson->id, ['character_name' => $character]);
                        $counts['cast']++;
                    }
                }
            } else {
                $counts['cast'] += count($credits['cast'] ?? []);
            }

            usleep(250000);
        }

        $this->info('Writer doldurulan: '.$counts['writer']);
        $this->info('DoP doldurulan: '.$counts['cinematographer']);
        $this->info('Besteci doldurulan: '.$counts['composer']);
        $this->info('Karakter adı doldurulan: '.$counts['cast']);
        $this->info('Atlanan film: '.$skipped);
        if ($dryRun) {
            $this->warn('Dry-run modu: veritabanında değişiklik yapılmadı.');
        }

        return self::SUCCESS;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchTmdbCredits(Film $film): ?array
    {
        if (! $film->tmdb_id || ! filled(config('services.tmdb_api_key'))) {
            return null;
        }

        try {
            $data = Cache::remember('tmdb-credits-'.$film->tmdb_id, now()->addDay(), function () use ($film) {
                $response = Http::retry(2, 500)
                    ->timeout(15)
                    ->acceptJson()
                    ->get('https://api.themoviedb.org/3/movie/'.$film->tmdb_id.'/credits', [
                        'api_key' => config('services.tmdb_api_key'),
                        'language' => 'en-US',
                    ]);

                return $response->successful() ? $response->json() : null;
            });

            if (! is_array($data) || isset($data['status_code'])) {
                return null;
            }

            $crew = collect($data['crew'] ?? []);
            $names = fn (callable $filter, int $limit = 2) => $crew->filter($filter)
                ->pluck('name')->unique()->take($limit)->implode(', ');

            return [
                'writer' => $names(fn ($c) => in_array($c['job'] ?? '', ['Writing', 'Screenplay', 'Writer', 'Novel', 'Story'], true)) ?: null,
                'cinematographer' => $names(fn ($c) => ($c['job'] ?? '') === 'Director of Photography', 1) ?: null,
                'composer' => $names(fn ($c) => in_array($c['job'] ?? '', ['Original Music Composer', 'Music', 'Composer'], true), 1) ?: null,
                'cast' => collect($data['cast'] ?? [])->take(10)->map(fn ($c) => [
                    'name' => $c['name'],
                    'character' => $this->cleanCharacter($c['character'] ?? null),
                ])->all(),
            ];
        } catch (\Throwable) {
            return null;
        }
    }


    private function normalizeName(string $name): string
    {
        return mb_strtolower(trim($name));
    }

    /**
     * Yalnızca ekip alanlarındaki isimlerden crew pivotları senkronlar; cast stringine dokunmaz.
     *
     * @param  array<string, string>  $updates
     */
    private function syncCrewPivots(Film $film, array $updates): void
    {
        $departments = [
            'writer' => 'writing',
            'cinematographer' => 'cinematography',
            'composer' => 'music',
        ];

        foreach ($departments as $field => $department) {
            if (! isset($updates[$field])) {
                continue;
            }

            $names = collect(explode(',', $updates[$field]))
                ->map(fn ($n) => trim($n))->filter()->unique()->values();

            foreach ($names as $index => $name) {
                $person = Person::findOrCreateByName($name);
                $exists = $film->people()
                    ->wherePivot('person_id', $person->id)
                    ->wherePivot('department', $department)
                    ->exists();
                if (! $exists) {
                    $film->people()->attach($person->id, [
                        'department' => $department,
                        'billing_order' => $index,
                    ]);
                }
            }
        }
    }

    private function cleanCharacter(?string $character): string
    {
        if (! filled($character)) {
            return '';
        }

        $clean = preg_replace('/\s*\((voice|uncredited|archive footage|self)[^)]*\)/i', '', (string) $character) ?? (string) $character;

        return Str::limit(trim($clean), 255, '');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function loadFallback(): array
    {
        $path = database_path('seeders/data/film-credits.json');
        if (! file_exists($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }
}
