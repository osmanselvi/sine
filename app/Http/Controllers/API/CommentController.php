<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Comment;
use App\Models\Interview;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CommentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $comments = Comment::with(['user', 'review', 'article', 'interview'])
            ->rootComments()
            ->where(function ($query) {
                $query->whereHas('review', fn ($q) => $q->where('status', 'approved'))
                    ->orWhereHas('article', fn ($q) => $q->where('status', 'approved'))
                    ->orWhereHas('interview', fn ($q) => $q->where('status', 'approved'));
            })
            ->latest()
            ->paginate(20);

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
        $user = $request->user();

        $validated = $request->validate([
            'review_id' => 'nullable|integer|exists:reviews,id',
            'article_id' => 'nullable|integer|exists:articles,id',
            'interview_id' => 'nullable|integer|exists:interviews,id',
            'content' => 'required|string',
            'parent_id' => 'nullable|integer',
        ]);

        $targets = collect(['review_id', 'article_id', 'interview_id'])
            ->filter(fn (string $key) => filled($validated[$key] ?? null));

        if ($targets->count() !== 1) {
            throw ValidationException::withMessages([
                'target' => 'Bir yoruma tam olarak bir hedef (eleştiri, makale veya röportaj) bağlanmalıdır.',
            ]);
        }

        $targetKey = $targets->first();
        $targetId = $validated[$targetKey];

        $target = match ($targetKey) {
            'review_id' => Review::find($targetId),
            'article_id' => Article::find($targetId),
            'interview_id' => Interview::find($targetId),
        };

        $isOwner = $target !== null && $target->user_id === $user->id;
        abort_unless(
            $target !== null
                && ($target->status === 'approved' || $user->canApproveContent() || $isOwner),
            404
        );

        $parentId = (int) ($validated['parent_id'] ?? 0);
        if ($parentId > 0) {
            $parent = Comment::find($parentId);
            if (! $parent || (int) $parent->{$targetKey} !== (int) $targetId) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Yanıtlanan yorum aynı içeriğe ait olmalıdır.',
                ]);
            }
        }

        $comment = Comment::create([
            'user_id' => $user->id,
            $targetKey => $targetId,
            'content' => $validated['content'],
            'parent_id' => $parentId,
        ]);

        return response()->json([
            'success' => true,
            'data' => $comment->load('user'),
            'message' => 'Yorum başarıyla oluşturuldu',
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Comment $comment): JsonResponse
    {
        $target = $comment->review ?? $comment->article ?? $comment->interview;
        $user = $request->user();

        abort_unless(
            $target !== null
                && ($target->status === 'approved'
                    || ($user && ($user->canApproveContent() || $target->user_id === $user->id))),
            404
        );

        return response()->json([
            'success' => true,
            'data' => $comment->load(['user', 'review', 'article', 'interview']),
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
