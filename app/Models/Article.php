<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Article extends Model
{
    protected $fillable = [
        'user_id',
        'film_id',
        'title',
        'slug',
        'category',
        'excerpt',
        'content',
        'cover_image',
        'reading_time',
        'status',
        'approved_by',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'reading_time' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function film(): BelongsTo
    {
        return $this->belongsTo(Film::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Moderation history for this content.
     */
    public function moderationLogs(): MorphMany
    {
        return $this->morphMany(ModerationLog::class, 'moderatable')->latest();
    }

    /**
     * Root comments on this article.
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->where('parent_id', 0);
    }

    /**
     * Users who liked this article.
     */
    public function likes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'article_likes')->withTimestamps();
    }

    /**
     * Users who bookmarked this article.
     */
    public function bookmarkedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'article_bookmarks')->withTimestamps();
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
