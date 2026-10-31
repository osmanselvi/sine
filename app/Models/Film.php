<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Film extends Model
{
    protected $fillable = [
        'tmdb_id', 'title', 'original_title', 'original_language', 'slug',
        'description', 'year', 'runtime', 'country', 'genre',
        'director', 'writer', 'cinematographer', 'composer',
        'cast', 'poster_url', 'backdrop_url', 'trailer_url', 'status',
        'is_film_of_the_day', 'curator_pitch',
        'created_by', 'approved_by', 'translations',
    ];

    protected function casts(): array
    {
        return [
            'translations' => 'array',
            'is_film_of_the_day' => 'boolean',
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
     * Calculate the Bayesian weighted rating (WR = (v / (v + m)) * R + (m / (v + m)) * C).
     */
    public function weightedRating(float $priorMean = 8.4, int $minVotes = 3): ?float
    {
        $votes = $this->relationLoaded('reviews')
            ? $this->reviews->count()
            : $this->reviews()->count();

        if ($votes === 0) {
            return null;
        }

        $rawAvg = (float) ($this->relationLoaded('reviews')
            ? $this->reviews->avg('rating')
            : $this->reviews()->avg('rating'));

        $weighted = (($votes / ($votes + $minVotes)) * $rawAvg)
            + (($minVotes / ($votes + $minVotes)) * $priorMean);

        return round($weighted, 2);
    }

    /**
     * Convert standard YouTube watch/short URLs into an embeddable URL for the cinema lightbox.
     */
    public function embedTrailerUrl(): ?string
    {
        if (! filled($this->trailer_url)) {
            return null;
        }

        if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([A-Za-z0-9_-]{6,})/', (string) $this->trailer_url, $matches)) {
            return 'https://www.youtube.com/embed/'.$matches[1].'?rel=0';
        }

        return null;
    }
}
