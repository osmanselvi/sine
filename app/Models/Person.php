<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Person extends Model
{
    protected $table = 'people';

    protected $fillable = [
        'name',
        'slug',
        'bio',
        'photo_url',
        'birth_date',
        'country',
        'tmdb_id',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    /**
     * All films associated with this person across all departments.
     */
    public function films(): BelongsToMany
    {
        return $this->belongsToMany(Film::class, 'film_person')
            ->withPivot(['department', 'character_name', 'billing_order'])
            ->withTimestamps();
    }

    /**
     * Films directed by this person.
     */
    public function directedFilms(): BelongsToMany
    {
        return $this->belongsToMany(Film::class, 'film_person')
            ->wherePivot('department', 'directing')
            ->withPivot(['department', 'character_name', 'billing_order'])
            ->orderByDesc('year');
    }

    /**
     * Films in which this person acted.
     */
    public function actedFilms(): BelongsToMany
    {
        return $this->belongsToMany(Film::class, 'film_person')
            ->wherePivot('department', 'acting')
            ->withPivot(['department', 'character_name', 'billing_order'])
            ->orderByDesc('year');
    }

    /**
     * Films written by this person.
     */
    public function writtenFilms(): BelongsToMany
    {
        return $this->belongsToMany(Film::class, 'film_person')
            ->wherePivot('department', 'writing')
            ->withPivot(['department', 'character_name', 'billing_order'])
            ->orderByDesc('year');
    }

    /**
     * Films shot (cinematography) by this person.
     */
    public function shotFilms(): BelongsToMany
    {
        return $this->belongsToMany(Film::class, 'film_person')
            ->wherePivot('department', 'cinematography')
            ->withPivot(['department', 'character_name', 'billing_order'])
            ->orderByDesc('year');
    }

    /**
     * Films scored (music) by this person.
     */
    public function composedFilms(): BelongsToMany
    {
        return $this->belongsToMany(Film::class, 'film_person')
            ->wherePivot('department', 'music')
            ->withPivot(['department', 'character_name', 'billing_order'])
            ->orderByDesc('year');
    }

    /**
     * Festival awards won or nominated for this person.
     */
    public function awards(): HasMany
    {
        return $this->hasMany(FilmAward::class);
    }

    /**
     * Interviews conducted with this person.
     */
    public function interviews(): HasMany
    {
        return $this->hasMany(Interview::class);
    }

    /**
     * Find or create a Person by name.
     */
    public static function findOrCreateByName(string $name): self
    {
        $cleanName = trim($name);
        $slug = Str::slug($cleanName);

        return self::firstOrCreate(
            ['slug' => $slug],
            ['name' => $cleanName]
        );
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
