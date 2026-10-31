<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FilmLog extends Model
{
    protected $fillable = [
        'user_id',
        'film_id',
        'watched_at',
        'is_rewatch',
        'liked',
    ];

    protected function casts(): array
    {
        return [
            'watched_at' => 'date',
            'is_rewatch' => 'boolean',
            'liked' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function film(): BelongsTo
    {
        return $this->belongsTo(Film::class);
    }
}
