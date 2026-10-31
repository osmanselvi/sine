<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $comments = Comment::with('user', 'review')->rootComments()->latest()->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $comments,
            'message' => 'Yorumlar listelendi',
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
            'review_id' => 'required|exists:reviews,id',
            'content' => 'required|string',
            'parent_id' => ['nullable', 'integer', function ($attribute, $value, $fail) {
                if ((int) $value === 0) {
                    return;
                }
                if (! is_null($value) && ! is_numeric($value)) {
                    return $fail('parent_id must be an integer or 0');
                }
                $comment = Comment::find($value);
                if (! $comment) {
                    return $fail('The selected parent comment is invalid.');
                }
            }],
        ]);

        $validated['parent_id'] = $validated['parent_id'] ?? 0;

        $comment = Comment::create($validated);

        return response()->json([
            'success' => true,
            'data' => $comment,
            'message' => 'Yorum başarıyla oluşturuldu',
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Comment $comment): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $comment,
            'message' => 'Yorum detayları',
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Comment $comment): JsonResponse
    {
        Gate::authorize('update', $comment);

        $validated = $request->validate([
            'content' => 'sometimes|required|string',
        ]);

        $comment->update($validated);

        return response()->json([
            'success' => true,
            'data' => $comment,
            'message' => 'Yorum güncellendi',
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Comment $comment): JsonResponse
    {
        Gate::authorize('delete', $comment);

        $comment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Yorum silindi',
        ]);
    }
}
