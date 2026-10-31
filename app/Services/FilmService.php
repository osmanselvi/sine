<?php

namespace App\Services;

use App\Models\Film;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class FilmService
{
    /**
     * TMDB API base URL
     */
    private const BASE_URL = 'https://api.themoviedb.org/3';

    /**
     * TMDB Image base URL
     */
    private const IMAGE_BASE_URL = 'https://image.tmdb.org/t/p';

    /**
     * TMDB API key from environment
     */
    private string $apiKey;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->apiKey = config('services.tmdb_api_key');
    }

    /**
     * Get popular movies from TMDB
     */
    public function getPopularMovies(int $page = 1): array
    {
        $response = Http::get(
            $this->getUrl('/movie/popular'),
            ['page' => $page, 'language' => 'en-US']
        );

        return $this->handleResponse($response);
    }

    /**
     * Get movie details by ID
     */
    public function getMovieDetails(int $movieId, string $language = 'en-US'): array
    {
        $response = Http::get(
            $this->getUrl("/movie/{$movieId}"),
            ['language' => $language]
        );

        return $this->handleResponse($response);
    }

    /**
     * Search movies by query
     */
    public function searchMovies(string $query, string $language = 'en-US', int $page = 1): array
    {
        $response = Http::get(
            $this->getUrl('/search/movie'),
            [
                'query' => $query,
                'language' => $language,
                'page' => $page,
            ]
        );

        return $this->handleResponse($response);
    }

    /**
     * Get movie trailers
     */
    public function getMovieTrailers(int $movieId): array
    {
        $response = Http::get(
            $this->getUrl("/movie/{$movieId}/videos"),
            ['language' => 'en-US']
        );

        return $this->handleResponse($response);
    }

    /**
     * Get movie images (posters, backdrops)
     */
    public function getMovieImages(int $movieId): array
    {
        $response = Http::get(
            $this->getUrl("/movie/{$movieId}/images"),
            ['language' => 'en-US']
        );

        return $this->handleResponse($response);
    }

    /**
     * Get genres from TMDB
     */
    public function getGenres(): array
    {
        $response = Http::get(
            $this->getUrl('/genre/movie/list'),
            ['language' => 'en-US']
        );

        return $this->handleResponse($response);
    }

    /**
     * Map TMDB movie data to our Film model data
     */
    public function mapToFilmData(array $tmdbData): array
    {
        $genresResponse = $this->getGenres();
        $genreMap = collect($genresResponse['genres'] ?? [])->pluck('name', 'id')->all();
        $genreNames = [];

        foreach ($tmdbData['genre_ids'] ?? [] as $genreId) {
            if (isset($genreMap[$genreId])) {
                $genreNames[] = $genreMap[$genreId];
            }
        }

        if (empty($genreNames) && isset($tmdbData['genres']) && is_array($tmdbData['genres'])) {
            foreach ($tmdbData['genres'] as $genre) {
                if (isset($genre['name'])) {
                    $genreNames[] = $genre['name'];
                }
            }
        }

        $posterPath = $tmdbData['poster_path'] ?? null;
        $fullPosterUrl = $posterPath
            ? self::IMAGE_BASE_URL.'/w500'.$posterPath
            : null;

        $trailerKey = null;
        if (isset($tmdbData['id'])) {
            $trailers = $this->getMovieTrailers($tmdbData['id']);
            foreach ($trailers['results'] ?? [] as $trailer) {
                if ($trailer['type'] === 'Trailer' && $trailer['site'] === 'YouTube') {
                    $trailerKey = $trailer['key'];
                    break;
                }
            }
        }

        return [
            'title' => $tmdbData['title'] ?? $tmdbData['name'] ?? 'Unknown Title',
            'slug' => Str::slug($tmdbData['title'] ?? $tmdbData['name'] ?? 'unknown-movie'),
            'description' => $tmdbData['overview'] ?? null,
            'year' => $tmdbData['release_date'] ?? null ? substr($tmdbData['release_date'], 0, 4) : null,
            'country' => null, // TMDB doesn't directly provide country, can be inferred or left null
            'genre' => implode(', ', $genreNames) ?? 'Unknown',
            'director' => null, // Not directly available from TMDB movie endpoint without credits
            'cast' => null, // Can be fetched from credits endpoint
            'poster_url' => $fullPosterUrl,
            'trailer_url' => $trailerKey ? 'https://www.youtube.com/watch?v='.$trailerKey : null,
        ];
    }

    /**
     * Create or update film from TMDB data
     */
    public function syncMovieFromTMDB(int $tmdbId): ?Film
    {
        $details = $this->getMovieDetails($tmdbId);

        $filmData = $this->mapToFilmData($details);

        // Check if film already exists by slug or create new
        $film = Film::firstOrNew(['slug' => $filmData['slug']]);

        $film->fill($filmData);

        // Try to get more details from credits endpoint if needed
        // $film->director = ...;
        // $film->cast = ...;

        if ($film->save()) {
            return $film;
        }

        return null;
    }

    /**
     * Handle API response and convert to array
     */
    private function handleResponse(mixed $response): array
    {
        $body = $response->body();

        // Decode JSON from response body
        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('TMDB API response parse error: '.json_last_error_msg());
        }

        // If the data is already an array (successful response), return it
        if (is_array($data)) {
            return $data;
        }

        // Fallback: return associative array with body
        return ['body' => $body, 'status' => $response->status()];
    }

    /**
     * Build full TMDB API URL
     */
    private function getUrl(string $endpoint): string
    {
        return self::BASE_URL.$endpoint.'?api_key='.$this->apiKey;
    }
}
