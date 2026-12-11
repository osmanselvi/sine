<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Film extends Model
{
    protected $fillable = [
        'tmdb_id', 'title', 'original_title', 'original_language', 'slug',
        'description', 'year', 'runtime', 'country', 'genre',
        'director', 'writer', 'cinematographer', 'composer',
        'cast', 'poster_url', 'backdrop_url', 'trailer_url', 'status',
        'is_film_of_the_day', 'curator_pitch',
        'created_by', 'approved_by', 'weighted_rating', 'translations',
    ];

    protected function casts(): array
    {
        return [
            'translations' => 'array',
            'is_film_of_the_day' => 'boolean',
            'weighted_rating' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (self $film) {
            $film->syncPeopleFromStrings();
        });
    }

    /**
     * Get the reviews for the film.
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Moderation history for this content.
     */
    public function moderationLogs(): MorphMany
    {
        return $this->morphMany(ModerationLog::class, 'moderatable')->latest();
    }

    /**
     * Get the comments for the film (via reviews).
     */
    public function comments(): HasManyThrough
    {
        return $this->hasManyThrough(Comment::class, Review::class);
    }

    /**
     * All people associated with this film.
     */
    public function people(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'film_person')
            ->withPivot(['department', 'character_name', 'billing_order'])
            ->withTimestamps();
    }

    /**
     * Directors of this film.
     */
    public function directors(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'film_person')
            ->wherePivot('department', 'directing')
            ->withPivot(['department', 'character_name', 'billing_order']);
    }

    /**
     * Actors in this film.
     */
    public function actors(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'film_person')
            ->wherePivot('department', 'acting')
            ->withPivot(['department', 'character_name', 'billing_order'])
            ->orderByPivot('billing_order');
    }

    /**
     * Screenwriters of this film.
     */
    public function writers(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'film_person')
            ->wherePivot('department', 'writing')
            ->withPivot(['department', 'character_name', 'billing_order']);
    }

    /**
     * Cinematographers (Directors of Photography) of this film.
     */
    public function cinematographers(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'film_person')
            ->wherePivot('department', 'cinematography')
            ->withPivot(['department', 'character_name', 'billing_order']);
    }

    /**
     * Original music composers of this film.
     */
    public function composers(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'film_person')
            ->wherePivot('department', 'music')
            ->withPivot(['department', 'character_name', 'billing_order']);
    }

    /**
     * Festival awards & nominations for this film.
     */
    public function awards(): HasMany
    {
        return $this->hasMany(FilmAward::class);
    }

    /**
     * The film's most recent award (by year).
     */
    public function latestAward(): HasOne
    {
        return $this->hasOne(FilmAward::class)->latestOfMany('year');
    }

    /**
     * Gallery stills for this film, in display order.
     */
    public function stills(): HasMany
    {
        return $this->hasMany(FilmStill::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Approved reviews written by critic/curator-role users.
     */
    public function criticReviews(): HasMany
    {
        return $this->reviews()->approved()
            ->whereHas('user', fn ($q) => $q->whereIn('role', [
                \App\Enums\UserRole::Admin->value,
                \App\Enums\UserRole::WebAdmin->value,
                \App\Enums\UserRole::Yonetmen->value,
                \App\Enums\UserRole::Yapimci->value,
            ]));
    }

    /**
     * Approved reviews written by general audience users.
     */
    public function audienceReviews(): HasMany
    {
        return $this->reviews()->approved()
            ->whereHas('user', fn ($q) => $q->where('role', \App\Enums\UserRole::Izleyici->value));
    }

    /**
     * Collections containing this film.
     */
    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class, 'collection_film')
            ->withPivot(['position', 'curator_note'])
            ->withTimestamps();
    }

    /**
     * Interviews with the director or cast of this film.
     */
    public function interviews(): HasMany
    {
        return $this->hasMany(Interview::class);
    }

    /**
     * Cinema articles discussing this film.
     */
    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    /**
     * Scope a query to only include approved films.
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    /**
     * Synchronize normalized Person records from crew and cast string columns.
     */
    public function syncPeopleFromStrings(): void
    {
        $crewDepartments = [
            'directing' => $this->director,
            'writing' => $this->writer,
            'cinematography' => $this->cinematographer,
            'music' => $this->composer,
        ];

        foreach ($crewDepartments as $department => $rawNames) {
            if (! filled($rawNames)) {
                continue;
            }

            $names = collect(explode(',', (string) $rawNames))
                ->map(fn (string $name) => trim($name))
                ->filter()
                ->unique()
                ->values();

            foreach ($names as $idx => $personName) {
                $person = Person::findOrCreateByName($personName);
                $exists = $this->people()
                    ->wherePivot('person_id', $person->id)
                    ->wherePivot('department', $department)
                    ->exists();

                if (! $exists) {
                    $this->people()->attach($person->id, [
                        'department' => $department,
                        'billing_order' => $idx,
                    ]);
                }
            }
        }

        if (filled($this->cast)) {
            $actors = collect(explode(',', (string) $this->cast))
                ->map(fn (string $name) => trim($name))
                ->filter()
                ->unique()
                ->values();

            foreach ($actors as $idx => $rawActor) {
                $actorName = $rawActor;
                $characterName = null;

                if (preg_match('/^(.+?)\s*\((.+?)\)$/', $rawActor, $matches)) {
                    $actorName = trim($matches[1]);
                    $characterName = trim($matches[2]);
                }

                $person = Person::findOrCreateByName($actorName);
                $existingPivot = $this->people()
                    ->wherePivot('person_id', $person->id)
                    ->wherePivot('department', 'acting')
                    ->first();

                if (! $existingPivot) {
                    $this->people()->attach($person->id, [
                        'department' => 'acting',
                        'character_name' => $characterName,
                        'billing_order' => $idx,
                    ]);
                } elseif ($characterName && empty($existingPivot->pivot->character_name)) {
                    $this->people()
                        ->wherePivot('department', 'acting')
                        ->updateExistingPivot($person->id, [
                            'character_name' => $characterName,
                        ]);
                }
            }
        }
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Küratör/Sinefil grubunun ortalama puanı ve oy sayısı.
     *
     * @return array{average: ?float, count: int}
     */
    public function criticRating(): array
    {
        if ($this->relationLoaded('criticReviews')) {
            $reviews = $this->criticReviews;

            return [
                'average' => $reviews->count() ? round((float) $reviews->avg('rating'), 2) : null,
                'count' => $reviews->count(),
            ];
        }

        $query = $this->criticReviews();
        $count = $query->count();

        return [
            'average' => $count ? round((float) $query->avg('rating'), 2) : null,
            'count' => $count,
        ];
    }

    /**
     * Genel izleyici grubunun ortalama puanı ve oy sayısı.
     *
     * @return array{average: ?float, count: int}
     */
    public function audienceRating(): array
    {
        if ($this->relationLoaded('audienceReviews')) {
            $reviews = $this->audienceReviews;

            return [
                'average' => $reviews->count() ? round((float) $reviews->avg('rating'), 2) : null,
                'count' => $reviews->count(),
            ];
        }

        $query = $this->audienceReviews();
        $count = $query->count();

        return [
            'average' => $count ? round((float) $query->avg('rating'), 2) : null,
            'count' => $count,
        ];
    }

    /**
     * Bayesian weighted rating for a review subset (null below min votes).
     */
    private function bayesianForReviews(int $votes, ?float $rawAvg, float $priorMean, int $minVotes): ?float
    {
        if ($votes === 0 || $rawAvg === null) {
            return null;
        }

        return round((($votes / ($votes + $minVotes)) * $rawAvg) + (($minVotes / ($votes + $minVotes)) * $priorMean), 2);
    }

    public function criticWeightedRating(): ?float
    {
        $rating = $this->criticRating();
        if ($rating['count'] < 2) {
            return null;
        }

        return $this->bayesianForReviews($rating['count'], $rating['average'], 8.4, 2);
    }

    public function audienceWeightedRating(): ?float
    {
        $rating = $this->audienceRating();
        if ($rating['count'] < 5) {
            return null;
        }

        return $this->bayesianForReviews($rating['count'], $rating['average'], 8.4, 5);
    }

    /**
     * Calculate the Bayesian weighted rating (WR = (v / (v + m)) * R + (m / (v + m)) * C).
     * Önce önbelleklenmiş `weighted_rating` sütununu kullanır.
     */
    public function weightedRating(float $priorMean = 8.4, int $minVotes = 3): ?float
    {
        if ($this->weighted_rating !== null) {
            return round((float) $this->weighted_rating, 2);
        }

        if ($this->relationLoaded('reviews')) {
            $approved = $this->reviews->where('status', 'approved');
            $votes = $approved->count();
            if ($votes === 0) {
                return null;
            }

            return $this->bayesianForReviews($votes, (float) $approved->avg('rating'), $priorMean, $minVotes);
        }

        $votes = $this->reviews()->approved()->count();

        if ($votes === 0) {
            return null;
        }

        $rawAvg = (float) $this->reviews()->approved()->avg('rating');

        return $this->bayesianForReviews($votes, $rawAvg, $priorMean, $minVotes);
    }

    /**
     * Persist the Bayesian weighted rating into the denormalized column.
     */
    public function recalculateWeightedRating(): void
    {
        $votes = $this->reviews()->approved()->count();
        $value = null;

        if ($votes > 0) {
            $rawAvg = (float) $this->reviews()->approved()->avg('rating');
            $value = round((($votes / ($votes + 3)) * $rawAvg) + ((3 / ($votes + 3)) * 8.4), 2);
        }

        $this->forceFill(['weighted_rating' => $value])->saveQuietly();
    }

    /**
     * Convert the trailer URL (YouTube/Vimeo) into an embeddable URL.
     */
    public function embedTrailerUrl(): ?string
    {
        return \App\Support\VideoEmbed::embedUrl($this->trailer_url ? (string) $this->trailer_url : null);
    }
}
