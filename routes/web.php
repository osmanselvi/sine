<?php

use App\Http\Controllers\DashboardController;
use App\Models\Article;
use App\Models\Collection;
use App\Models\Film;
use App\Models\FilmLog;
use App\Models\Interview;
use App\Models\Person;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    $filmOfTheDay = Schema::hasTable('films') && Schema::hasColumn('films', 'is_film_of_the_day')
        ? Film::query()
            ->with(['directors', 'awards', 'reviews'])
            ->where('is_film_of_the_day', true)
            ->first()
        : null;

    $collections = Schema::hasTable('collections')
        ? Collection::query()
            ->with(['films' => fn ($q) => $q->limit(4), 'user'])
            ->withCount('films')
            ->latest()
            ->limit(6)
            ->get()
        : collect();

    $latestArticles = Schema::hasTable('articles')
        ? Article::query()
            ->approved()
            ->with(['author', 'film'])
            ->latest('published_at')
            ->latest()
            ->limit(4)
            ->get()
        : collect();

    $latestInterviews = Schema::hasTable('interviews')
        ? Interview::query()
            ->approved()
            ->with(['film', 'person'])
            ->latest('published_at')
            ->latest()
            ->limit(4)
            ->get()
        : collect();

    return view('home', [
        'filmOfTheDay' => $filmOfTheDay,
        'collections' => $collections,
        'latestArticles' => $latestArticles,
        'latestInterviews' => $latestInterviews,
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
        'reviews' => fn ($query) => $query->with([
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

    // Build 1-10 rating distribution histogram
    $ratingCounts = $film->reviews->groupBy('rating')->map->count();
    $totalReviews = $film->reviews->count();
    $ratingHistogram = [];
    for ($score = 10; $score >= 1; $score--) {
        $count = $ratingCounts->get($score, 0);
        $ratingHistogram[$score] = [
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

    return view('articles.show', [
        'article' => $article,
        'relatedArticles' => $relatedArticles,
    ]);
})->name('articles.show');

Route::get('/interviews/{interview:slug}', function (Interview $interview) {
    if ($interview->status !== null && $interview->status !== 'approved') {
        $user = Auth::user();
        $canPreview = $user && ($user->canApproveContent() || $interview->user_id === $user->id);
        abort_unless($canPreview, 404);
    }

    $interview->load(['film', 'person', 'author']);

    return view('interviews.show', [
        'interview' => $interview,
    ]);
})->name('interviews.show');

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::post('/dashboard/films', [DashboardController::class, 'storeFilm'])->name('dashboard.films.store');
Route::post('/dashboard/interviews', [DashboardController::class, 'storeInterview'])->name('dashboard.interviews.store');
Route::post('/dashboard/articles', [DashboardController::class, 'storeArticle'])->name('dashboard.articles.store');
Route::post('/dashboard/collections', [DashboardController::class, 'storeCollection'])->name('dashboard.collections.store');
Route::post('/dashboard/film-of-the-day', [DashboardController::class, 'setFilmOfTheDay'])->name('dashboard.film-of-the-day');
Route::post('/dashboard/moderate', [DashboardController::class, 'moderate'])->name('dashboard.moderate');
Route::put('/dashboard/users/{targetUser}/role', [DashboardController::class, 'updateUserRole'])->name('dashboard.users.role');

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
    $reviews = $member->reviews()->with('film')->withCount('likes')->latest()->get();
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
