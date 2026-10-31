<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReviewController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $reviews = Review::with('user', 'film')
            ->withCount('likes')
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $reviews,
            'message' => 'Eleştiriler listelendi',
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        if (! $request->filled('user_id') && $request->user()) {
            $request->merge(['user_id' => $request->user()->id]);
        }

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'film_id' => 'required|exists:films,id',
            'content' => 'required|string',
            'rating' => 'required|integer|min:1|max:10',
            'contains_spoiler' => 'sometimes|boolean',
        ]);

        $validated['contains_spoiler'] = (bool) ($validated['contains_spoiler'] ?? false);

        $review = Review::create($validated);

        return response()->json([
            'success' => true,
            'data' => $review,
            'message' => 'Eleştiri başarıyla oluşturuldu',
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Review $review): JsonResponse
    {
        $review->loadCount('likes');

        return response()->json([
            'success' => true,
            'data' => $review,
            'message' => 'Eleştiri detayları',
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Review $review): JsonResponse
    {
        Gate::authorize('update', $review);

        $validated = $request->validate([
            'content' => 'sometimes|required|string',
            'rating' => 'sometimes|required|integer|min:1|max:10',
            'contains_spoiler' => 'sometimes|boolean',
        ]);

        $review->update($validated);

        return response()->json([
            'success' => true,
            'data' => $review,
            'message' => 'Eleştiri güncellendi',
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Review $review): JsonResponse
    {
        Gate::authorize('delete', $review);

        $review->delete();

        return response()->json([
            'success' => true,
            'message' => 'Eleştiri silindi',
        ]);
    }

    /**
     * Toggle like on a review.
     */
    public function toggleLike(Request $request, Review $review): JsonResponse
    {
        $user = $request->user();
        $changes = $user->likedReviews()->toggle($review->id);
        $liked = count($changes['attached']) > 0;

        return response()->json([
            'success' => true,
            'liked' => $liked,
            'likes_count' => $review->likes()->count(),
            'message' => $liked ? 'Eleştiri beğenildi' : 'Beğeni geri alındı',
        ]);
    }
}
