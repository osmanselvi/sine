<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Collection;
use App\Models\Interview;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\View\View;

class FeedController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = $request->string('tab', 'all')->toString();
        if (! in_array($tab, ['all', 'reviews', 'articles', 'interviews', 'collections'], true)) {
            $tab = 'all';
        }

        $followingIds = $user->following()->pluck('users.id');

        $isEmptyFeed = $followingIds->isEmpty();

        $suggestedUsers = collect();
        if ($isEmptyFeed) {
            $suggestedUsers = User::query()
                ->whereKeyNot($user->id)
                ->withCount('followers')
                ->orderByDesc('followers_count')
                ->limit(5)
                ->get();
        }

        $items = collect();
        $paginator = null;

        if (! $isEmptyFeed) {
            if ($tab === 'all') {
                $reviews = Review::query()->approved()
                    ->whereIn('user_id', $followingIds)
                    ->with(['user', 'film'])->latest()->limit(5)->get()
                    ->map(fn ($m) => $this->card($m, 'review'));
                $articles = Article::query()->approved()
                    ->whereIn('user_id', $followingIds)
                    ->with('author')->latest()->limit(5)->get()
                    ->map(fn ($m) => $this->card($m, 'article'));
                $interviews = Interview::query()->approved()
                    ->whereIn('user_id', $followingIds)
                    ->with(['author', 'film'])->latest()->limit(5)->get()
                    ->map(fn ($m) => $this->card($m, 'interview'));
                $collections = Collection::query()
                    ->whereIn('user_id', $followingIds)
                    ->with('user')->withCount('films')->latest()->limit(5)->get()
                    ->map(fn ($m) => $this->card($m, 'collection'));

                $items = $reviews->concat($articles)->concat($interviews)->concat($collections)
                    ->sortByDesc(fn ($item) => $item['created_at'])
                    ->take(20)
                    ->values();
            } else {
                $perPage = 12;
                if ($tab === 'reviews') {
                    $paginator = Review::query()->approved()
                        ->whereIn('user_id', $followingIds)
                        ->with(['user', 'film'])->latest()->paginate($perPage)->withQueryString();
                } elseif ($tab === 'articles') {
                    $paginator = Article::query()->approved()
                        ->whereIn('user_id', $followingIds)
                        ->with('author')->latest()->paginate($perPage)->withQueryString();
                } elseif ($tab === 'interviews') {
                    $paginator = Interview::query()->approved()
                        ->whereIn('user_id', $followingIds)
                        ->with(['author', 'film'])->latest()->paginate($perPage)->withQueryString();
                } else {
                    $paginator = Collection::query()
                        ->whereIn('user_id', $followingIds)
                        ->with('user')->withCount('films')->latest()->paginate($perPage)->withQueryString();
                }

                $typeMap = ['reviews' => 'review', 'articles' => 'article', 'interviews' => 'interview', 'collections' => 'collection'];
                $items = $paginator->getCollection()->map(fn ($m) => $this->card($m, $typeMap[$tab]))->values();
            }
        }

        return view('feed.index', [
            'tab' => $tab,
            'items' => $items,
            'paginator' => $paginator,
            'isEmptyFeed' => $isEmptyFeed,
            'suggestedUsers' => $suggestedUsers,
            'followingCount' => $followingIds->count(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function card(object $model, string $type): array
    {
        return match ($type) {
            'review' => [
                'type' => 'review',
                'title' => $model->film?->title ?? 'Film',
                'url' => $model->film ? route('films.show', $model->film->slug).'#review-'.$model->id : '#',
                'author' => $model->user,
                'authorName' => $model->user?->name ?? 'Kullanıcı',
                'created_at' => $model->created_at,
                'meta' => '★ '.$model->rating.'/10',
                'excerpt' => \Illuminate\Support\Str::limit(strip_tags($model->content ?? ''), 180),
            ],
            'article' => [
                'type' => 'article',
                'title' => $model->title,
                'url' => route('articles.show', $model->slug),
                'author' => $model->author,
                'authorName' => $model->author?->name ?? 'Yazar',
                'created_at' => $model->created_at,
                'meta' => $model->category,
                'excerpt' => $model->excerpt ?? \Illuminate\Support\Str::limit(strip_tags($model->content ?? ''), 160),
            ],
            'interview' => [
                'type' => 'interview',
                'title' => $model->title,
                'url' => route('interviews.show', $model->slug),
                'author' => $model->author,
                'authorName' => $model->author?->name ?? 'Yazar',
                'created_at' => $model->created_at,
                'meta' => $model->interviewee_name.' • '.($model->film?->title ?? ''),
                'excerpt' => $model->excerpt ?? '',
            ],
            default => [
                'type' => 'collection',
                'title' => $model->title,
                'url' => route('collections.show', $model->slug),
                'author' => $model->user,
                'authorName' => $model->user?->name ?? 'Kullanıcı',
                'created_at' => $model->created_at,
                'meta' => ($model->films_count ?? 0).' film',
                'excerpt' => $model->description ?? '',
            ],
        };
    }
}
