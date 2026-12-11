<?php

namespace App\Http\Controllers;

use App\Models\FilmAward;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FestivalController extends Controller
{
    public function index(): View
    {
        $festivals = FilmAward::query()
            ->selectRaw('festival_name')
            ->selectRaw('COUNT(*) as awards_count')
            ->selectRaw('COUNT(DISTINCT film_id) as films_count')
            ->selectRaw('MIN(year) as year_from')
            ->selectRaw('MAX(year) as year_to')
            ->selectRaw("SUM(CASE WHEN result = 'winner' THEN 1 ELSE 0 END) as winners_count")
            ->selectRaw("SUM(CASE WHEN result = 'nominee' THEN 1 ELSE 0 END) as nominees_count")
            ->selectRaw("SUM(CASE WHEN result = 'official_selection' THEN 1 ELSE 0 END) as selections_count")
            ->groupBy('festival_name')
            ->orderByDesc('awards_count')
            ->orderBy('festival_name')
            ->get();

        return view('festivals.index', ['festivals' => $festivals]);
    }

    public function show(string $festival): View
    {
        $festivalName = urldecode($festival);

        $awards = FilmAward::query()
            ->with(['film', 'person'])
            ->where('festival_name', $festivalName)
            ->orderByDesc('year')
            ->orderBy('award_name')
            ->get();

        abort_if($awards->isEmpty(), 404);

        $grouped = $awards->groupBy('year');

        return view('festivals.show', [
            'festivalName' => $festivalName,
            'groupedAwards' => $grouped,
            'totalAwards' => $awards->count(),
            'filmsCount' => $awards->pluck('film_id')->unique()->count(),
        ]);
    }
}
