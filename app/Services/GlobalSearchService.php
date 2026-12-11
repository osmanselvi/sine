<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Collection;
use App\Models\Film;
use App\Models\Interview;
use App\Models\Person;
use Illuminate\Support\Str;

class GlobalSearchService
{
    public const TYPES = ['film', 'person', 'article', 'interview', 'collection'];

    /**
     * @return array<string, array{total: int, items: array<int, array<string, mixed>>}>
     */
    public function search(string $query, ?string $type = null, int $limit = 10): array
    {
        $query = trim($query);
        $limit = max(1, min($limit, 50));

        $empty = ['total' => 0, 'items' => []];

        if (mb_strlen($query) < 2) {
            return [
                'films' => $empty,
                'people' => $empty,
                'articles' => $empty,
                'interviews' => $empty,
                'collections' => $empty,
            ];
        }

        $like = '%'.$this->escapeLike($query).'%';

        $groups = [
            'films' => fn () => $this->searchFilms($query, $like, $limit),
            'people' => fn () => $this->searchPeople($query, $like, $limit),
            'articles' => fn () => $this->searchArticles($query, $like, $limit),
            'interviews' => fn () => $this->searchInterviews($query, $like, $limit),
            'collections' => fn () => $this->searchCollections($query, $like, $limit),
        ];

        $typeMap = [
            'film' => 'films',
            'person' => 'people',
            'article' => 'articles',
            'interview' => 'interviews',
            'collection' => 'collections',
        ];

        if ($type !== null && isset($typeMap[$type])) {
            return array_merge(
                array_map(fn () => $empty, $groups),
                [$typeMap[$type] => $groups[$typeMap[$type]]()]
            );
        }

        if ($type === 'all') {
            $allLimit = min($limit, 5);
            $groups = array_map(fn ($fn) => fn () => $fn(), $groups);
            // 'all' görünümünde her gruptan ilk 5 (controller limit'i kısar)
            $results = [];
            foreach ($groups as $key => $fn) {
                $results[$key] = $fn();
            }

            return $results;
        }

        $results = [];
        foreach ($groups as $key => $fn) {
            $results[$key] = $fn();
        }

        return $results;
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    private function rankByTitle(string $column): string
    {
        return "CASE WHEN LOWER({$column}) = LOWER(?) THEN 0 WHEN LOWER({$column}) LIKE LOWER(?) THEN 1 ELSE 2 END";
    }

    /**
     * @return array{total: int, items: array<int, array<string, mixed>>}
     */
    private function searchFilms(string $query, string $like, int $limit): array
    {
        $base = Film::query()
            ->where(function ($q) {
                $q->where('status', 'approved')->orWhereNull('status');
            })
            ->where(function ($q) use ($like) {
                $q->where('title', 'like', $like)
                    ->orWhere('original_title', 'like', $like)
                    ->orWhere('director', 'like', $like)
                    ->orWhere('cast', 'like', $like)
                    ->orWhere('genre', 'like', $like)
                    ->orWhere('country', 'like', $like)
                    ->orWhere('year', 'like', $like);
            });

        $total = (clone $base)->count();

        $films = $base
            ->orderByRaw($this->rankByTitle('title'), [$query, $query.'%'])
            ->orderByDesc('year')
            ->limit($limit)
            ->get();

        return [
            'total' => $total,
            'items' => $films->map(fn (Film $film) => [
                'id' => $film->id,
                'title' => $film->title,
                'url' => route('films.show', $film->slug),
                'subtitle' => trim(implode(' • ', array_filter([
                    $film->year,
                    $film->director ? 'Yön: '.$film->director : null,
                    $film->genre,
                ]))),
                'image' => $film->poster_url,
                'type' => 'film',
            ])->all(),
        ];
    }

    /**
     * @return array{total: int, items: array<int, array<string, mixed>>}
     */
    private function searchPeople(string $query, string $like, int $limit): array
    {
        $base = Person::query()
            ->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('bio', 'like', $like)
                    ->orWhere('country', 'like', $like);
            });

        $total = (clone $base)->count();

        $people = $base
            ->orderByRaw($this->rankByTitle('name'), [$query, $query.'%'])
            ->limit($limit)
            ->get();

        return [
            'total' => $total,
            'items' => $people->map(fn (Person $person) => [
                'id' => $person->id,
                'title' => $person->name,
                'url' => route('people.show', $person->slug),
                'subtitle' => $person->country ?: ($person->birth_date?->format('Y') ?? ''),
                'image' => $person->photo_url ?? null,
                'type' => 'person',
            ])->all(),
        ];
    }

    /**
     * @return array{total: int, items: array<int, array<string, mixed>>}
     */
    private function searchArticles(string $query, string $like, int $limit): array
    {
        $base = Article::query()
            ->approved()
            ->where(function ($q) use ($like) {
                $q->where('title', 'like', $like)
                    ->orWhere('excerpt', 'like', $like)
                    ->orWhere('content', 'like', $like);
            });

        $total = (clone $base)->count();

        $articles = $base
            ->orderByRaw($this->rankByTitle('title'), [$query, $query.'%'])
            ->latest('published_at')
            ->latest()
            ->limit($limit)
            ->get();

        return [
            'total' => $total,
            'items' => $articles->map(fn (Article $article) => [
                'id' => $article->id,
                'title' => $article->title,
                'url' => route('articles.show', $article->slug),
                'subtitle' => $article->excerpt ? Str::limit($article->excerpt, 120) : $article->category,
                'image' => $article->cover_image,
                'type' => 'article',
            ])->all(),
        ];
    }

    /**
     * @return array{total: int, items: array<int, array<string, mixed>>}
     */
    private function searchInterviews(string $query, string $like, int $limit): array
    {
        $base = Interview::query()
            ->approved()
            ->where(function ($q) use ($like) {
                $q->where('title', 'like', $like)
                    ->orWhere('excerpt', 'like', $like)
                    ->orWhere('content', 'like', $like)
                    ->orWhere('interviewee_name', 'like', $like);
            });

        $total = (clone $base)->count();

        $interviews = $base
            ->orderByRaw($this->rankByTitle('title'), [$query, $query.'%'])
            ->latest('published_at')
            ->latest()
            ->limit($limit)
            ->get();

        return [
            'total' => $total,
            'items' => $interviews->map(fn (Interview $interview) => [
                'id' => $interview->id,
                'title' => $interview->title,
                'url' => route('interviews.show', $interview->slug),
                'subtitle' => $interview->interviewee_name.' • '.($interview->excerpt ? Str::limit($interview->excerpt, 100) : ''),
                'image' => null,
                'type' => 'interview',
            ])->all(),
        ];
    }

    /**
     * @return array{total: int, items: array<int, array<string, mixed>>}
     */
    private function searchCollections(string $query, string $like, int $limit): array
    {
        $base = Collection::query()
            ->where(function ($q) use ($like) {
                $q->where('title', 'like', $like)
                    ->orWhere('description', 'like', $like);
            });

        $total = (clone $base)->count();

        $collections = $base
            ->orderByRaw($this->rankByTitle('title'), [$query, $query.'%'])
            ->latest()
            ->limit($limit)
            ->get();

        return [
            'total' => $total,
            'items' => $collections->map(fn (Collection $collection) => [
                'id' => $collection->id,
                'title' => $collection->title,
                'url' => route('collections.show', $collection->slug),
                'subtitle' => $collection->description ? Str::limit($collection->description, 120) : 'Seçki',
                'image' => null,
                'type' => 'collection',
            ])->all(),
        ];
    }
}
