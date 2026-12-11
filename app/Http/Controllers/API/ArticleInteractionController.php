<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ArticleInteractionController extends Controller
{
    public function toggleLike(Request $request, Article $article): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        abort_unless($article->status === 'approved', 404);

        $changes = $user->likedArticles()->toggle($article->id);
        $liked = count($changes['attached']) > 0;

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'liked' => $liked,
                'likes_count' => $article->likes()->count(),
                'message' => $liked ? 'Yazı beğenildi.' : 'Beğeni geri alındı.',
            ]);
        }

        return back()->with('status', $liked ? 'Yazı beğenildi.' : 'Beğeni geri alındı.');
    }

    public function toggleBookmark(Request $request, Article $article): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        abort_unless($article->status === 'approved', 404);

        $changes = $user->bookmarkedArticles()->toggle($article->id);
        $bookmarked = count($changes['attached']) > 0;

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'bookmarked' => $bookmarked,
                'bookmarks_count' => $article->bookmarkedBy()->count(),
                'message' => $bookmarked ? 'Yazı kaydedildi.' : 'Kayıt kaldırıldı.',
            ]);
        }

        return back()->with('status', $bookmarked ? 'Yazı kaydedildi.' : 'Kayıt kaldırıldı.');
    }
}
