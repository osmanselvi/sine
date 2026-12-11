<?php

namespace App\Console\Commands;

use App\Models\Film;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class BackfillFilmMedia extends Command
{
    protected $signature = 'cinema:backfill-media {--dry-run} {--only=}';

    protected $description = 'TMDB (veya fallback verisi) ile film backdrop ve stills bilgilerini doldurur';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $only = $this->option('only') ?: 'backdrops,stills';
        $onlyParts = array_filter(array_map('trim', explode(',', $only)));

        $fallback = $this->loadFallback();

        $films = Film::query()->orderBy('title')->get();

        $backdropFilled = 0;
        $stillsFilms = 0;
        $stillsAdded = 0;
        $skipped = 0;

        foreach ($films as $film) {
            $media = $this->fetchTmdbMedia($film);

            if ($media === null) {
                $media = $fallback[$film->slug] ?? null;
            }

            if ($media === null) {
                $skipped++;
                $this->warn("Atlandı (veri yok): {$film->title}");
                continue;
            }

            $backdropUrl = $media['backdrop_url'] ?? null;
            $stillUrls = $media['stills'] ?? [];

            if ($backdropUrl && (! $film->backdrop_url || str_starts_with((string) $film->backdrop_url, 'https://placehold.co'))) {
                if (! $dryRun) {
                    $film->forceFill(['backdrop_url' => $backdropUrl])->saveQuietly();
                }
                $backdropFilled++;
            } elseif ($film->backdrop_url) {
                $backdropFilled++;
            }

            if (in_array('stills', $onlyParts, true) && $stillUrls) {
                $existingUrls = $film->stills()->pluck('image_url')->all();
                $maxOrder = (int) $film->stills()->max('sort_order');
                $addedForFilm = 0;

                foreach ($stillUrls as $still) {
                    $url = is_array($still) ? ($still['url'] ?? null) : $still;
                    $caption = is_array($still) ? ($still['caption'] ?? null) : null;
                    if (! $url || ! str_starts_with($url, 'https://') || in_array($url, $existingUrls, true)) {
                        continue;
                    }
                    if (! $dryRun) {
                        $film->stills()->create([
                            'image_url' => $url,
                            'caption' => $caption,
                            'sort_order' => ++$maxOrder,
                        ]);
                    } else {
                        $maxOrder++;
                    }
                    $existingUrls[] = $url;
                    $addedForFilm++;
                }

                if ($addedForFilm > 0 || $film->stills()->exists()) {
                    $stillsFilms++;
                    $stillsAdded += $addedForFilm;
                }
            }
        }

        $this->info('Backdrop doldurulan: '.$backdropFilled.'/'.$films->count());
        $this->info("Stills eklenen: {$stillsFilms} film, {$stillsAdded} görsel");
        $this->info("Atlanan: {$skipped}");
        if ($dryRun) {
            $this->warn('Dry-run modu: veritabanında değişiklik yapılmadı.');
        }

        return self::SUCCESS;
    }

    /**
     * @return array<string, array{backdrop_url: ?string, stills: array<int, array{url: string, caption: ?string}>}>|null
     */
    private function fetchTmdbMedia(Film $film): ?array
    {
        if (! $film->tmdb_id || ! filled(config('services.tmdb_api_key'))) {
            return null;
        }

        try {
            $cacheKey = 'tmdb-images-'.$film->tmdb_id;
            $data = Cache::remember($cacheKey, now()->addDay(), function () use ($film) {
                $response = Http::retry(2, 500)
                    ->timeout(15)
                    ->acceptJson()
                    ->get('https://api.themoviedb.org/3/movie/'.$film->tmdb_id.'/images', [
                        'api_key' => config('services.tmdb_api_key'),
                        'language' => 'en-US',
                    ]);

                return $response->successful() ? $response->json() : null;
            });

            if (! is_array($data) || empty($data['backdrops'])) {
                return null;
            }

            $backdrops = collect($data['backdrops'])
                ->map(fn ($b) => $b['file_path'] ?? null)
                ->filter()
                ->values();

            if ($backdrops->isEmpty()) {
                return null;
            }

            return [
                'backdrop_url' => 'https://image.tmdb.org/t/p/w1280'.$backdrops->first(),
                'stills' => $backdrops->take(8)->map(fn ($path) => [
                    'url' => 'https://image.tmdb.org/t/p/w800'.$path,
                    'caption' => null,
                ])->all(),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function loadFallback(): array
    {
        $path = database_path('seeders/data/film-media.json');
        if (! file_exists($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }
}
