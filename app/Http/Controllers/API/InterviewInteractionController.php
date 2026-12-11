<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Interview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InterviewInteractionController extends Controller
{
    public function toggleLike(Request $request, Interview $interview): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        abort_unless($interview->status === 'approved', 404);

        $changes = $user->likedInterviews()->toggle($interview->id);
        $liked = count($changes['attached']) > 0;

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'liked' => $liked,
                'likes_count' => $interview->likes()->count(),
                'message' => $liked ? 'Röportaj beğenildi.' : 'Beğeni geri alındı.',
            ]);
        }

        return back()->with('status', $liked ? 'Röportaj beğenildi.' : 'Beğeni geri alındı.');
    }

    public function toggleBookmark(Request $request, Interview $interview): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        abort_unless($interview->status === 'approved', 404);

        $changes = $user->bookmarkedInterviews()->toggle($interview->id);
        $bookmarked = count($changes['attached']) > 0;

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'bookmarked' => $bookmarked,
                'bookmarks_count' => $interview->bookmarkedBy()->count(),
                'message' => $bookmarked ? 'Röportaj kaydedildi.' : 'Kayıt kaldırıldı.',
            ]);
        }

        return back()->with('status', $bookmarked ? 'Röportaj kaydedildi.' : 'Kayıt kaldırıldı.');
    }
}
