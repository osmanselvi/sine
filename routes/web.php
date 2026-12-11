<?php

use App\Http\Controllers\API\ArticleInteractionController;
use App\Http\Controllers\API\InterviewInteractionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\FestivalController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SearchController;
use App\Models\Article;
use App\Models\Collection;
use App\Models\Film;
use App\Models\FilmLog;
use App\Models\Interview;
use App\Models\Person;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/login', fn () => redirect()->route('home', ['login' => 1]))
    ->name('login');

Route::get('/search', [SearchController::class, 'index'])->name('search.index');
Route::get('/festivals', [FestivalController::class, 'index'])->name('festivals.index');
Route::get('/festivals/{festival}', [FestivalController::class, 'show'])->name('festivals.show');

Route::get('/', function () {
    $filmOfTheDay = Cache::remember('home:fotd', now()->addMinutes(10), function () {
        return Schema::hasTable('films') && Schema::hasColumn('films', 'is_film_of_the_day')
            ? Film::query()
                ->with(['directors', 'awards', 'reviews' => fn ($query) => $query->approved()])
                ->where('is_film_of_the_day', true)
                ->first()
            : null;
    });

    $collections = Cache::remember('home:collections', now()->addMinutes(10), function () {
        return Schema::hasTable('collections')
            ? Collection::query()
                ->with(['films' => fn ($q) => $q->limit(4), 'user'])
                ->withCount('films')
                ->latest()
                ->limit(6)
                ->get()
            : collect();
    });

    $latestArticles = Cache::remember('home:articles', now()->addMinutes(5), function () {
        return Schema::hasTable('articles')
            ? Article::query()
                ->approved()
                ->with(['author', 'film'])
                ->latest('published_at')
                ->latest()
                ->limit(4)
                ->get()
            : collect();
    });

    $latestInterviews = Cache::remember('home:interviews', now()->addMinutes(5), function () {
        return Schema::hasTable('interviews')
            ? Interview::query()
                ->approved()
                ->with(['film', 'person'])
                ->latest('published_at')
                ->latest()
                ->limit(4)
                ->get()
            : collect();
    });

    $awardedFilms = Cache::remember('home:awarded', now()->addMinutes(10), function () {
        return Schema::hasTable('film_awards')
            ? Film::query()
                ->where(fn ($q) => $q->where('status', 'approved')->orWhereNull('status'))
                ->whereHas('awards')
                ->withCount('awards')
                ->with('latestAward')
                ->orderByDesc('awards_count')
                ->orderByDesc('year')
                ->limit(4)
                ->get()
            : collect();
    });

    return view('home', [
        'filmOfTheDay' => $filmOfTheDay,
        'collections' => $collections,
        'latestArticles' => $latestArticles,
        'latestInterviews' => $latestInterviews,
        'awardedFilms' => $awardedFilms,
    ]);
})->name('home');

Route::get('/films/{film:slug}', function (Film $film) {
    $user = Auth::user();
    if ($film->status !== null && $film->status !== 'approved') {
        $canPreview = $user && ($user->canApproveContent() || $film->created_by === $user->id);
        abort_unless($canPreview, 404);
    }

    if ($film->people()->count() === 0 && (filled($film->director) || filled($film->cast))) {
        $film->syncPeopleFromStrings();
    }

    $film->load([
        'directors',
        'writers',
        'cinematographers',
        'composers',
        'actors',
        'awards.person',
        'collections',
        'interviews' => fn ($q) => $q->approved()->with(['person', 'author'])->latest(),
        'articles' => fn ($q) => $q->approved()->with('author')->latest(),
        'stills',
        'reviews' => fn ($query) => $query->approved()->with([
            'user',
            'likes',
            'comments' => fn ($q) => $q->with(['user', 'replies.user'])->latest(),
        ])->withCount('likes')->latest(),
    ]);

    $actors = collect(explode(',', (string) $film->cast))
        ->map(function (string $actor) {
            $trimmed = trim($actor);
            if (preg_match('/^(.+?)\s*\((.+?)\)$/', $trimmed, $m)) {
                return trim($m[1]);
            }

            return $trimmed;
        })
        ->filter()
        ->unique()
        ->values();

    $directorFilms = collect();
    if (filled($film->director)) {
        $directorFilms = Film::query()
            ->where(fn ($q) => $q->where('status', 'approved')->orWhereNull('status'))
            ->where('director', $film->director)
            ->whereKeyNot($film->id)
            ->latest('year')
            ->limit(8)
            ->get();
    }

    $filmsByActor = [];
    foreach ($actors as $actor) {
        $matchingFilms = Film::query()
            ->where(fn ($q) => $q->where('status', 'approved')->orWhereNull('status'))
            ->where('cast', 'like', "%{$actor}%")
            ->whereKeyNot($film->id)
            ->latest('year')
            ->limit(6)
            ->get();

        if ($matchingFilms->isNotEmpty()) {
            $filmsByActor[$actor] = $matchingFilms;
        }
    }

    // Küratör/izleyici puanları yüklü koleksiyondan (ekstra sorgusuz)
    $criticReviewsLoaded = $film->reviews->filter(fn ($r) => $r->user && $r->user->isCritic());
    $audienceReviewsLoaded = $film->reviews->filter(fn ($r) => ! $r->user || ! $r->user->isCritic());
    $criticRatingData = [
        'average' => $criticReviewsLoaded->count() ? round((float) $criticReviewsLoaded->avg('rating'), 2) : null,
        'count' => $criticReviewsLoaded->count(),
    ];
    $audienceRatingData = [
        'average' => $audienceReviewsLoaded->count() ? round((float) $audienceReviewsLoaded->avg('rating'), 2) : null,
        'count' => $audienceReviewsLoaded->count(),
    ];
    $bayes = function (?float $avg, int $votes, int $minVotes) {
        if ($avg === null || $votes === 0 || $votes < $minVotes) {
            return null;
        }

        return round((($votes / ($votes + $minVotes)) * $avg) + (($minVotes / ($votes + $minVotes)) * 8.4), 2);
    };
    $criticWeightedData = $bayes($criticRatingData['average'], $criticRatingData['count'], 2);
    $audienceWeightedData = $bayes($audienceRatingData['average'], $audienceRatingData['count'], 5);

    // Build 1-10 rating distribution histogram
    $ratingCounts = $film->reviews->groupBy('rating')->map->count();
    $totalReviews = $film->reviews->count();
    $ratingHistogram = [];
    for ($score = 10; $score >= 1; $score--) {
        $count = $ratingCounts->get($score, 0);
        $ratingHistogram[$score] = [
            'stars' => $score / 2,
            'label' => number_format($score / 2, 1, ',', ''),
            'count' => $count,
            'percentage' => $totalReviews > 0 ? round(($count / $totalReviews) * 100) : 0,
        ];
    }

    $inWatchlist = $user ? $user->watchlistFilms()->where('films.id', $film->id)->exists() : false;
    $watchedLog = $user ? FilmLog::where('user_id', $user->id)->where('film_id', $film->id)->latest()->first() : null;

    return view('films.show', [
        'film' => $film,
        'actors' => $actors,
        'directorFilms' => $directorFilms,
        'filmsByActor' => $filmsByActor,
        'ratingHistogram' => $ratingHistogram,
        'totalReviews' => $totalReviews,
        'criticRating' => $criticRatingData,
        'audienceRating' => $audienceRatingData,
        'criticWeightedRating' => $criticWeightedData,
        'audienceWeightedRating' => $audienceWeightedData,
        'inWatchlist' => $inWatchlist,
        'watchedLog' => $watchedLog,
    ]);
})->name('films.show');

Route::get('/people/{person:slug}', function (Person $person) {
    $directedFilms = $person->directedFilms()->with('reviews')->get();
    $actedFilms = $person->actedFilms()->with('reviews')->get();
    $writtenFilms = $person->writtenFilms()->with('reviews')->get();
    $shotFilms = $person->shotFilms()->with('reviews')->get();
    $composedFilms = $person->composedFilms()->with('reviews')->get();
    $awards = Schema::hasTable('film_awards')
        ? $person->awards()->with('film')->orderByDesc('year')->get()
        : collect();
    $interviews = Schema::hasTable('interviews')
        ? $person->interviews()->approved()->with('film')->latest()->get()
        : collect();

    return view('people.show', [
        'person' => $person,
        'directedFilms' => $directedFilms,
        'actedFilms' => $actedFilms,
        'writtenFilms' => $writtenFilms,
        'shotFilms' => $shotFilms,
        'composedFilms' => $composedFilms,
        'awards' => $awards,
        'interviews' => $interviews,
    ]);
})->name('people.show');

Route::get('/collections/{collection:slug}', function (Collection $collection) {
    $collection->load(['films', 'user']);

    return view('collections.show', [
        'collection' => $collection,
    ]);
})->name('collections.show');

Route::get('/articles', function () {
    $articles = Article::query()
        ->approved()
        ->with(['author', 'film'])
        ->latest('published_at')
        ->latest()
        ->paginate(12);

    return view('articles.index', [
        'articles' => $articles,
    ]);
})->name('articles.index');

Route::get('/articles/{article:slug}', function (Article $article) {
    if ($article->status !== null && $article->status !== 'approved') {
        $user = Auth::user();
        $canPreview = $user && ($user->canApproveContent() || $article->user_id === $user->id);
        abort_unless($canPreview, 404);
    }

    $article->load(['author', 'film']);
    $relatedArticles = Article::query()
        ->approved()
        ->whereKeyNot($article->id)
        ->latest()
        ->limit(3)
        ->get();

    $comments = $article->comments()
        ->with(['user', 'replies.user'])
        ->latest()
        ->get();

    $user = Auth::user();

    return view('articles.show', [
        'article' => $article,
        'relatedArticles' => $relatedArticles,
        'contentHtml' => app(\App\Support\MarkdownRenderer::class)->render($article->content),
        'comments' => $comments,
        'likesCount' => $article->likes()->count(),
        'bookmarksCount' => $article->bookmarkedBy()->count(),
        'isLiked' => $user ? $user->likedArticles()->where('articles.id', $article->id)->exists() : false,
        'isBookmarked' => $user ? $user->bookmarkedArticles()->where('articles.id', $article->id)->exists() : false,
    ]);
})->name('articles.show');

Route::get('/interviews/{interview:slug}', function (Interview $interview) {
    if ($interview->status !== null && $interview->status !== 'approved') {
        $user = Auth::user();
        $canPreview = $user && ($user->canApproveContent() || $interview->user_id === $user->id);
        abort_unless($canPreview, 404);
    }

    $interview->load(['film', 'person', 'author']);

    $comments = $interview->comments()
        ->with(['user', 'replies.user'])
        ->latest()
        ->get();

    $user = Auth::user();

    return view('interviews.show', [
        'interview' => $interview,
        'comments' => $comments,
        'likesCount' => $interview->likes()->count(),
        'bookmarksCount' => $interview->bookmarkedBy()->count(),
        'isLiked' => $user ? $user->likedInterviews()->where('interviews.id', $interview->id)->exists() : false,
        'isBookmarked' => $user ? $user->bookmarkedInterviews()->where('interviews.id', $interview->id)->exists() : false,
    ]);
})->name('interviews.show');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('throttle:30,1')->group(function () {
        Route::post('/dashboard/films', [DashboardController::class, 'storeFilm'])->name('dashboard.films.store');
        Route::post('/dashboard/interviews', [DashboardController::class, 'storeInterview'])->name('dashboard.interviews.store');
        Route::post('/dashboard/articles', [DashboardController::class, 'storeArticle'])->name('dashboard.articles.store');
        Route::post('/dashboard/collections', [DashboardController::class, 'storeCollection'])->name('dashboard.collections.store');
        Route::post('/dashboard/film-of-the-day', [DashboardController::class, 'setFilmOfTheDay'])->name('dashboard.film-of-the-day');
        Route::post('/dashboard/moderate', [DashboardController::class, 'moderate'])->name('dashboard.moderate');
        Route::put('/dashboard/users/{targetUser}/role', [DashboardController::class, 'updateUserRole'])->name('dashboard.users.role');

        Route::put('/dashboard/films/{film}', [DashboardController::class, 'updateFilm'])->name('dashboard.films.update');
        Route::put('/dashboard/articles/{article}', [DashboardController::class, 'updateArticle'])->name('dashboard.articles.update');
        Route::put('/dashboard/interviews/{interview}', [DashboardController::class, 'updateInterview'])->name('dashboard.interviews.update');

        Route::post('/dashboard/films/{film}/awards', [DashboardController::class, 'storeAward'])->name('dashboard.films.awards.store');
        Route::put('/dashboard/awards/{award}', [DashboardController::class, 'updateAward'])->name('dashboard.awards.update');
        Route::delete('/dashboard/awards/{award}', [DashboardController::class, 'destroyAward'])->name('dashboard.awards.destroy');
        Route::put('/dashboard/people/{person}', [DashboardController::class, 'updatePerson'])->name('dashboard.people.update');

        Route::post('/dashboard/films/{film}/stills', [DashboardController::class, 'storeStill'])->name('dashboard.films.stills.store');
        Route::put('/dashboard/stills/{still}', [DashboardController::class, 'updateStill'])->name('dashboard.stills.update');
        Route::delete('/dashboard/stills/{still}', [DashboardController::class, 'destroyStill'])->name('dashboard.stills.destroy');
    });

    Route::get('/dashboard/films/{film}/edit', [DashboardController::class, 'editFilm'])->name('dashboard.films.edit');
    Route::get('/dashboard/articles/{article}/edit', [DashboardController::class, 'editArticle'])->name('dashboard.articles.edit');
    Route::get('/dashboard/interviews/{interview}/edit', [DashboardController::class, 'editInterview'])->name('dashboard.interviews.edit');

    Route::get('/dashboard/people', [DashboardController::class, 'peopleIndex'])->name('dashboard.people.index');
    Route::get('/dashboard/people/{person}/edit', [DashboardController::class, 'editPerson'])->name('dashboard.people.edit');

    Route::get('/profile/bookmarks', [DashboardController::class, 'bookmarks'])->name('profile.bookmarks');

    Route::get('/feed', [FeedController::class, 'index'])->name('feed');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    Route::middleware('throttle:60,1')->group(function () {
        Route::post('/articles/{article:slug}/like', [ArticleInteractionController::class, 'toggleLike'])->name('articles.like');
        Route::post('/articles/{article:slug}/bookmark', [ArticleInteractionController::class, 'toggleBookmark'])->name('articles.bookmark');
        Route::post('/interviews/{interview:slug}/like', [InterviewInteractionController::class, 'toggleLike'])->name('interviews.like');
        Route::post('/interviews/{interview:slug}/bookmark', [InterviewInteractionController::class, 'toggleBookmark'])->name('interviews.bookmark');
    });
});

Route::get('/profile', function () {
    $user = Auth::user();
    if (! $user) {
        return redirect()->route('home', ['login' => 1]);
    }

    $watchlist = $user->watchlistFilms()->latest('watchlists.created_at')->get();
    $diaryLogs = $user->filmLogs()->with('film')->latest('watched_at')->get();
    $userReviews = $user->reviews()->with('film')->withCount('likes')->latest()->get();
    $favoriteFilms = Schema::hasTable('user_favorite_films')
        ? $user->favoriteFilms()->get()
        : collect();
    $allFilms = Film::query()
        ->where(fn ($q) => $q->where('status', 'approved')->orWhereNull('status'))
        ->orderBy('title')
        ->get(['id', 'title', 'year']);

    return view('profile.show', [
        'user' => $user,
        'watchlist' => $watchlist,
        'diaryLogs' => $diaryLogs,
        'userReviews' => $userReviews,
        'favoriteFilms' => $favoriteFilms,
        'allFilms' => $allFilms,
    ]);
})->name('profile.show');

Route::post('/profile/showcase', [DashboardController::class, 'updateProfileShowcase'])->name('profile.showcase.update');

Route::get('/users/{member}', function (User $member) {
    $favoriteFilms = Schema::hasTable('user_favorite_films')
        ? $member->favoriteFilms()->get()
        : collect();
    $articles = Schema::hasTable('articles')
        ? $member->articles()->approved()->with('film')->latest()->get()
        : collect();
    $interviews = Schema::hasTable('interviews')
        ? $member->interviews()->approved()->with('film')->latest()->get()
        : collect();
    $collections = Schema::hasTable('collections')
        ? $member->collections()->withCount('films')->latest()->get()
        : collect();
    $reviews = $member->reviews()->approved()->with('film')->withCount('likes')->latest()->get();
    $followersCount = Schema::hasTable('user_follows') ? $member->followers()->count() : 0;
    $followingCount = Schema::hasTable('user_follows') ? $member->following()->count() : 0;
    $authUser = Auth::user();
    $isFollowing = ($authUser && Schema::hasTable('user_follows'))
        ? $authUser->following()->where('users.id', $member->id)->exists()
        : false;

    return view('users.show', [
        'member' => $member,
        'favoriteFilms' => $favoriteFilms,
        'articles' => $articles,
        'interviews' => $interviews,
        'collections' => $collections,
        'reviews' => $reviews,
        'followersCount' => $followersCount,
        'followingCount' => $followingCount,
        'isFollowing' => $isFollowing,
    ]);
})->name('users.show');

Route::post('/users/{member}/follow', [DashboardController::class, 'toggleFollow'])->name('users.follow');
