<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Film;
use App\Models\FilmLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FilmInteractionController extends Controller
{
    /**
     * Toggle a film in the authenticated user's watchlist.
     */
    public function toggleWatchlist(Request $request, Film $film): JsonResponse
    {
        $user = $request->user();
        $changes = $user->watchlistFilms()->toggle($film->id);
        $inWatchlist = count($changes['attached']) > 0;

        return response()->json([
            'success' => true,
            'in_watchlist' => $inWatchlist,
            'message' => $inWatchlist
                ? 'Film izleme listenize eklendi.'
                : 'Film izleme listenizden çıkarıldı.',
        ]);
    }

    /**
     * Log or toggle a watched film in the authenticated user's diary.
     */
    public function logWatched(Request $request, Film $film): JsonResponse
    {
        $user = $request->user();

        $existingLog = FilmLog::query()
            ->where('user_id', $user->id)
            ->where('film_id', $film->id)
            ->first();

        if ($existingLog && ! $request->boolean('is_rewatch')) {
            $existingLog->delete();

            return response()->json([
                'success' => true,
                'watched' => false,
                'message' => 'İzleme kaydı kaldırıldı.',
            ]);
        }

        $log = FilmLog::create([
            'user_id' => $user->id,
            'film_id' => $film->id,
            'watched_at' => $request->input('watched_at', now()->toDateString()),
            'is_rewatch' => $existingLog !== null || $request->boolean('is_rewatch'),
            'liked' => $request->boolean('liked'),
        ]);

        return response()->json([
            'success' => true,
            'watched' => true,
            'data' => $log,
            'message' => 'Film seyir günlüğünüze kaydedildi.',
        ], 201);
    }
}
