<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Review extends Model
{
    protected $fillable = [
        'content', 'rating', 'status', 'contains_spoiler', 'language', 'translations', 'user_id', 'film_id',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'contains_spoiler' => 'boolean',
            'translations' => 'array',
        ];
    }

    /**
     * Moderation history for this review.
     */
    public function moderationLogs(): MorphMany
    {
        return $this->morphMany(ModerationLog::class, 'moderatable')->latest();
    }

    /**
     * Scope a query to only include approved reviews.
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    /**
     * Get the user who wrote the review.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the film the review is for.
     */
    public function film(): BelongsTo
    {
        return $this->belongsTo(Film::class);
    }

    /**
     * Get the comments for the review.
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->where('parent_id', 0);
    }

    /**
     * Get the approved/recent comments only.
     */
    public function approvedComments(): HasMany
    {
        return $this->hasMany(Comment::class)->where('parent_id', 0);
    }

    /**
     * Users who liked this review.
     */
    public function likes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'review_likes')->withTimestamps();
    }
}
