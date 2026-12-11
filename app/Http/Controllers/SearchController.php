<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Film;
use App\Services\GlobalSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __construct(private GlobalSearchService $search) {}

    public function index(Request $request): JsonResponse|View
    {
        $query = trim((string) $request->string('q', '')->toString());
        $type = $request->string('type', 'all')->toString();
        if (! in_array($type, [...GlobalSearchService::TYPES, 'all'], true)) {
            $type = 'all';
        }
        $limit = min(max($request->integer('limit', 10), 1), 50);

        $groups = $this->search->search($query, $type === 'all' ? null : $type, $limit);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'query' => $query,
                'type' => $type,
                'groups' => $groups,
            ]);
        }

        return view('search.index', [
            'query' => $query,
            'type' => $type,
            'groups' => $groups,
            'popularFilms' => Film::query()
                ->where(fn ($q) => $q->where('status', 'approved')->orWhereNull('status'))
                ->latest('year')->limit(4)->get(),
            'latestArticles' => Article::approved()->latest('published_at')->latest()->limit(3)->get(),
        ]);
    }
}
