<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role', 'is_admin', 'bio'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_admin' => 'boolean',
        ];
    }

    /**
     * Check if the user has an administrative role (admin or webadmin).
     */
    /**
     * Küratör/Sinefil grubu: profesyonel roller (admin, webadmin, yonetmen, yapimci).
     * Null rol güvenlidir; ileride 'elestirmen' rolü eklenirse yalnızca burası güncellenir.
     */
    public function isCritic(): bool
    {
        if ($this->role === null) {
            return false;
        }

        $roleValue = $this->role instanceof UserRole ? $this->role->value : (string) $this->role;

        return $roleValue !== UserRole::Izleyici->value;
    }

    public function hasAdminPrivileges(): bool
    {
        return $this->is_admin
            || in_array($this->role, [UserRole::Admin, UserRole::WebAdmin], true);
    }

    /**
     * Only system admins can manage user roles.
     */
    public function canManageUsers(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * Admin and WebAdmin can approve or reject submitted films, interviews, articles, and reviews.
     */
    public function canApproveContent(): bool
    {
        return $this->hasAdminPrivileges();
    }

    /**
     * Yapimci, Yonetmen, WebAdmin, and Admin can submit film metadata.
     */
    public function canSubmitFilms(): bool
    {
        return in_array($this->role, [
            UserRole::Admin,
            UserRole::WebAdmin,
            UserRole::Yapimci,
            UserRole::Yonetmen,
        ], true) || $this->is_admin;
    }

    /**
     * Yapimci, Yonetmen, WebAdmin, and Admin can add director/actor interviews.
     */
    public function canSubmitInterviews(): bool
    {
        return in_array($this->role, [
            UserRole::Admin,
            UserRole::WebAdmin,
            UserRole::Yonetmen,
            UserRole::Yapimci,
        ], true) || $this->is_admin;
    }

    /**
     * All authenticated users can submit cinema articles (Yonetmen/Admin/WebAdmin/Izleyici).
     */
    public function canSubmitArticles(): bool
    {
        return true;
    }

    /**
     * Articles written by the user.
     */
    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    /**
     * Interviews added by the user.
     */
    public function interviews(): HasMany
    {
        return $this->hasMany(Interview::class);
    }

    /**
     * Get the reviews written by the user.
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Get the comments written by the user.
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * Get the films in the user's watchlist.
     */
    public function watchlistFilms(): BelongsToMany
    {
        return $this->belongsToMany(Film::class, 'watchlists')->withTimestamps();
    }

    /**
     * Get the user's watched film logs (Diary).
     */
    public function filmLogs(): HasMany
    {
        return $this->hasMany(FilmLog::class);
    }

    /**
     * Get the reviews liked by the user.
     */
    public function likedReviews(): BelongsToMany
    {
        return $this->belongsToMany(Review::class, 'review_likes')->withTimestamps();
    }

    /**
     * Articles liked by the user.
     */
    public function likedArticles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_likes')->withTimestamps();
    }

    /**
     * Articles bookmarked by the user.
     */
    public function bookmarkedArticles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_bookmarks')->withTimestamps();
    }

    /**
     * Interviews liked by the user.
     */
    public function likedInterviews(): BelongsToMany
    {
        return $this->belongsToMany(Interview::class, 'interview_likes')->withTimestamps();
    }

    /**
     * Interviews bookmarked by the user.
     */
    public function bookmarkedInterviews(): BelongsToMany
    {
        return $this->belongsToMany(Interview::class, 'interview_bookmarks')->withTimestamps();
    }

    /**
     * Get the collections curated by the user.
     */
    public function collections(): HasMany
    {
        return $this->hasMany(Collection::class);
    }

    /**
     * Get the user's top 4 favorite showcase films ("Vitrin").
     */
    public function favoriteFilms(): BelongsToMany
    {
        return $this->belongsToMany(Film::class, 'user_favorite_films')
            ->withPivot('position')
            ->orderByPivot('position')
            ->withTimestamps();
    }

    /**
     * Users who follow this user.
     */
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_follows', 'following_id', 'follower_id')
            ->withTimestamps();
    }

    /**
     * Users that this user is following.
     */
    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_follows', 'follower_id', 'following_id')
            ->withTimestamps();
    }
}
