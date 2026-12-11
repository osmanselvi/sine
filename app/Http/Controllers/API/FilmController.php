<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Film;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FilmController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Film::query()
            ->with('latestAward')
            ->withAvg(['reviews' => fn ($q) => $q->where('status', 'approved')], 'rating')
            ->withCount(['reviews' => fn ($q) => $q->where('status', 'approved'), 'awards'])
            ->where(function ($q) {
                $q->where('status', 'approved')->orWhereNull('status');
            });

        if ($request->filled('awarded')) {
            $query->whereHas('awards');
        }

        if ($request->filled('festival')) {
            $festival = $request->string('festival')->trim()->toString();
            $query->whereHas('awards', fn ($q) => $q->where('festival_name', $festival));
        }

        if ($request->filled('award_result')) {
            $result = $request->string('award_result')->trim()->toString();
            $query->whereHas('awards', fn ($q) => $q->where('result', $result));
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->toString();
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('original_title', 'like', "%{$search}%")
                    ->orWhere('translations', 'like', "%{$search}%")
                    ->orWhere('director', 'like', "%{$search}%")
                    ->orWhere('cast', 'like', "%{$search}%")
                    ->orWhere('genre', 'like', "%{$search}%")
                    ->orWhere('country', 'like', "%{$search}%")
                    ->orWhere('year', 'like', "%{$search}%");
            });
        }

        if ($request->filled('director')) {
            $director = $request->string('director')->trim()->toString();
            $query->where('director', $director);
        }

        if ($request->filled('actor')) {
            $actor = $request->string('actor')->trim()->toString();
            $query->where('cast', 'like', "%{$actor}%");
        }

        if ($request->filled('genre')) {
            $genre = $request->string('genre')->trim()->toString();
            $query->where('genre', 'like', "%{$genre}%");
        }

        if ($request->filled('year')) {
            $query->where('year', $request->integer('year'));
        }

        if ($request->filled('decade')) {
            $decade = $request->integer('decade');
            if ($decade >= 1900 && $decade <= 2020 && $decade % 10 === 0) {
                $query->whereBetween('year', [$decade, $decade + 9]);
            }
        }

        if ($request->filled('country')) {
            $country = $request->string('country')->trim()->toString();
            $query->where('country', $country);
        }

        $sort = $request->string('sort', 'latest')->toString();
        match ($sort) {
            'rating_desc' => $query->orderByDesc('weighted_rating')->orderByDesc('reviews_count'),
            'year_desc' => $query->orderByDesc('year')->orderBy('title'),
            'year_asc' => $query->orderBy('year')->orderBy('title'),
            'reviews_desc' => $query->orderByDesc('reviews_count')->orderByDesc('weighted_rating'),
            'awards_desc' => $query->orderByDesc('awards_count')->orderByDesc('year'),
            'title_asc' => $query->orderBy('title'),
            default => $query->latest(),
        };

        $perPage = min(max($request->integer('per_page', 12), 4), 50);
        $films = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $films,
            'message' => 'Filmler listelendi',
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canSubmitFilms(), 403, 'Film ekleme yetkiniz bulunmuyor.');

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:films',
            'description' => 'nullable|string',
            'year' => 'nullable|integer',
            'country' => 'nullable|string|max:100',
            'genre' => 'nullable|string|max:100',
            'director' => 'nullable|string|max:255',
            'cast' => 'nullable|string',
            'poster_url' => 'nullable|url',
            'trailer_url' => 'nullable|url',
        ]);

        $isApproved = $user->canApproveContent();
        $validated['status'] = $isApproved ? 'approved' : 'pending';
        $validated['created_by'] = $user->id;
        $validated['approved_by'] = $isApproved ? $user->id : null;

        $film = Film::create($validated);

        return response()->json([
            'success' => true,
            'data' => $film,
            'message' => 'Film başarıyla oluşturuldu',
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Film $film): JsonResponse
    {
        if ($film->status !== null && $film->status !== 'approved') {
            $user = $request->user('sanctum') ?? $request->user();
            $canView = $user && ($user->canApproveContent() || $film->created_by === $user->id);
            abort_unless($canView, 404);
        }

        $critic = $film->criticRating();
        $audience = $film->audienceRating();

        return response()->json([
            'success' => true,
            'data' => array_merge($film->toArray(), [
                'critic_rating' => $critic['average'],
                'critic_count' => $critic['count'],
                'audience_rating' => $audience['average'],
                'audience_count' => $audience['count'],
                'critic_weighted_rating' => $film->criticWeightedRating(),
                'audience_weighted_rating' => $film->audienceWeightedRating(),
                'weighted_rating' => $film->weightedRating(),
                'stills' => $film->stills,
            ]),
            'message' => 'Film detayları',
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Film $film): JsonResponse
    {
        $user = $request->user();
        $canEdit = $user && ($user->canApproveContent() || ($film->created_by && $film->created_by === $user->id));
        abort_unless($canEdit, 403, 'Bu filmi düzenleme yetkiniz bulunmuyor.');

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'slug' => 'sometimes|required|string|max:255|unique:films,slug,'.$film->id,
            'description' => 'nullable|string',
            'year' => 'nullable|integer',
            'country' => 'nullable|string|max:100',
            'genre' => 'nullable|string|max:100',
            'director' => 'nullable|string|max:255',
            'cast' => 'nullable|string',
            'poster_url' => 'nullable|url',
            'trailer_url' => 'nullable|url',
        ]);

        $film->update($validated);

        return response()->json([
            'success' => true,
            'data' => $film,
            'message' => 'Film güncellendi',
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Film $film): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canApproveContent(), 403, 'Bu filmi silme yetkiniz bulunmuyor.');

        $film->delete();

        return response()->json([
            'success' => true,
            'message' => 'Film silindi',
        ]);
    }
}
