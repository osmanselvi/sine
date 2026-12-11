<?php

use App\Http\Controllers\API\CommentController;
use App\Http\Controllers\API\ArticleInteractionController;
use App\Http\Controllers\API\FilmController;
use App\Http\Controllers\API\FilmInteractionController;
use App\Http\Controllers\API\InterviewInteractionController;
use App\Http\Controllers\API\ReviewController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

$sessionMiddleware = [
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
];

// Public authentication routes (with web session persistence for /dashboard & /profile)
Route::middleware(array_merge($sessionMiddleware, ['throttle:30,1']))->group(function () {
    Route::post('/register', [RegisterController::class, 'store']);
    Route::post('/login', [LoginController::class, 'login']);
});

// Public film read routes
Route::get('/films', [FilmController::class, 'index']);
Route::get('/films/{film}', [FilmController::class, 'show']);

// Küresel arama (herkese açık, yalnızca approved içerik)
Route::get('/search', [SearchController::class, 'index']);

// Public read routes for reviews and comments
Route::get('/reviews', [ReviewController::class, 'index']);
Route::get('/reviews/{review}', [ReviewController::class, 'show']);
Route::get('/comments', [CommentController::class, 'index']);
Route::get('/comments/{comment}', [CommentController::class, 'show']);

// Authenticated routes (supports both Sanctum tokens and stateful sessions)
Route::middleware(array_merge($sessionMiddleware, ['auth:sanctum']))->group(function () {
    // User info & automatic web session sync
    Route::get('/user', function (Request $request) {
        $user = $request->user();
        if ($user && ! Auth::guard('web')->check()) {
            Auth::guard('web')->login($user, true);
        }

        return response()->json([
            'success' => true,
            'data' => $user,
        ]);
    });

    // Logout
    Route::post('/logout', function (Request $request) {
        if ($request->user()?->currentAccessToken() && method_exists($request->user()->currentAccessToken(), 'delete')) {
            $request->user()->currentAccessToken()->delete();
        }

        Auth::guard('web')->logout();

        return response()->json(['success' => true, 'message' => 'Çıkış yapıldı.']);
    });

    // Protected film management routes (Yapimci, Yonetmen, WebAdmin, Admin)
    Route::post('/films', [FilmController::class, 'store']);
    Route::put('/films/{film}', [FilmController::class, 'update']);
    Route::delete('/films/{film}', [FilmController::class, 'destroy']);

    // Film personal archive interactions (Watchlist & Diary)
    Route::post('/films/{film}/watchlist', [FilmInteractionController::class, 'toggleWatchlist']);
    Route::post('/films/{film}/log', [FilmInteractionController::class, 'logWatched']);

    // Eleştiri write & like routes
    Route::post('/reviews', [ReviewController::class, 'store']);
    Route::put('/reviews/{review}', [ReviewController::class, 'update']);
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy']);
    Route::post('/reviews/{review}/like', [ReviewController::class, 'toggleLike']);

    // Yorum write routes
    Route::post('/comments', [CommentController::class, 'store']);
    Route::put('/comments/{comment}', [CommentController::class, 'update']);
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);

    // Article & interview interactions
    Route::post('/articles/{article}/like', [ArticleInteractionController::class, 'toggleLike']);
    Route::post('/articles/{article}/bookmark', [ArticleInteractionController::class, 'toggleBookmark']);
    Route::post('/interviews/{interview}/like', [InterviewInteractionController::class, 'toggleLike']);
    Route::post('/interviews/{interview}/bookmark', [InterviewInteractionController::class, 'toggleBookmark']);
});
