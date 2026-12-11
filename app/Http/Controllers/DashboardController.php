<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Article;
use App\Models\Collection;
use App\Models\Film;
use App\Models\FilmAward;
use App\Models\FilmStill;
use App\Models\Interview;
use App\Models\ModerationLog;
use App\Models\Person;
use App\Models\Review;
use App\Models\User;
use App\Notifications\ContentModeratedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the role-based dashboard.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('home', ['login' => 1]);
        }

        $films = Film::query()
            ->when(! $user->canApproveContent(), function ($query) use ($user) {
                $query->where(function ($q) use ($user) {
                    $q->where('status', 'approved')
                        ->orWhere('created_by', $user->id);
                });
            })
            ->orderBy('title')
            ->get(['id', 'title', 'year', 'director', 'status']);

        $pendingFilms = $user->canApproveContent()
            ? Film::with('moderationLogs.moderator')->where('status', 'pending')->latest()->get()
            : Film::with('moderationLogs.moderator')->where('created_by', $user->id)->latest()->get();

        $pendingInterviews = $user->canApproveContent()
            ? Interview::with(['film', 'author', 'moderationLogs.moderator'])->where('status', 'pending')->latest()->get()
            : Interview::with(['film', 'moderationLogs.moderator'])->where('user_id', $user->id)->latest()->get();

        $pendingArticles = $user->canApproveContent()
            ? Article::with(['film', 'author', 'moderationLogs.moderator'])->where('status', 'pending')->latest()->get()
            : Article::with(['film', 'moderationLogs.moderator'])->where('user_id', $user->id)->latest()->get();

        $pendingReviews = $user->canApproveContent()
            ? Review::with(['film', 'user'])->where('status', 'pending')->latest()->get()
            : collect();

        $allUsers = $user->canManageUsers()
            ? User::query()->orderBy('id')->get()
            : collect();

        return view('dashboard.index', [
            'user' => $user,
            'films' => $films,
            'pendingFilms' => $pendingFilms,
            'pendingInterviews' => $pendingInterviews,
            'pendingArticles' => $pendingArticles,
            'pendingReviews' => $pendingReviews,
            'allUsers' => $allUsers,
            'roles' => UserRole::cases(),
        ]);
    }

    /**
     * Store a new film from the dashboard (Yapimci, Yonetmen, WebAdmin, Admin).
     */
    public function storeFilm(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canSubmitFilms(), 403, 'Film ekleme yetkiniz bulunmuyor.');

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'original_title' => 'nullable|string|max:255',
            'year' => 'required|integer|min:1895|max:2035',
            'runtime' => 'nullable|integer|min:1|max:999',
            'country' => 'required|string|max:100',
            'genre' => 'required|string|max:150',
            'director' => 'required|string|max:255',
            'writer' => 'nullable|string|max:255',
            'cinematographer' => 'nullable|string|max:255',
            'composer' => 'nullable|string|max:255',
            'cast' => 'nullable|string',
            'description' => 'required|string',
            'poster_url' => 'nullable|url',
            'backdrop_url' => 'nullable|url',
            'trailer_url' => 'nullable|url',
        ]);

        $baseSlug = Str::slug($validated['original_title'] ?: $validated['title']) ?: 'film';
        $slug = $baseSlug;
        $counter = 1;
        while (Film::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $isApproved = $user->canApproveContent();

        $film = Film::create([
            'title' => $validated['title'],
            'original_title' => $validated['original_title'] ?: $validated['title'],
            'slug' => $slug,
            'year' => $validated['year'],
            'runtime' => $validated['runtime'] ?? null,
            'country' => $validated['country'],
            'genre' => $validated['genre'],
            'director' => $validated['director'],
            'writer' => $validated['writer'] ?? null,
            'cinematographer' => $validated['cinematographer'] ?? null,
            'composer' => $validated['composer'] ?? null,
            'cast' => $validated['cast'] ?? null,
            'description' => $validated['description'],
            'poster_url' => $validated['poster_url'] ?? null,
            'trailer_url' => $validated['trailer_url'] ?? null,
            'status' => $isApproved ? 'approved' : 'pending',
            'created_by' => $user->id,
            'approved_by' => $isApproved ? $user->id : null,
        ]);

        $message = $isApproved
            ? 'Film başarıyla eklendi ve yayına alındı.'
            : 'Film bilgileri kaydedildi ve Web Editörü (webadmin) onayına gönderildi.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $film,
                'message' => $message,
            ], 201);
        }

        return redirect()->route('dashboard')->with('status', $message);
    }

    /**
     * Show the film edit form.
     */
    public function editFilm(Request $request, Film $film): View
    {
        Gate::authorize('update', $film);

        $film->load(['awards', 'directors', 'writers', 'cinematographers', 'composers', 'actors']);

        return view('dashboard.films.edit', [
            'film' => $film,
            'people' => Person::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Update an existing film without changing its slug.
     */
    public function updateFilm(Request $request, Film $film): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $film);

        $user = $request->user();

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'original_title' => 'nullable|string|max:255',
            'year' => 'sometimes|required|integer|min:1895|max:2035',
            'runtime' => 'nullable|integer|min:1|max:999',
            'country' => 'sometimes|required|string|max:100',
            'genre' => 'sometimes|required|string|max:150',
            'director' => 'sometimes|required|string|max:255',
            'writer' => 'nullable|string|max:255',
            'cinematographer' => 'nullable|string|max:255',
            'composer' => 'nullable|string|max:255',
            'cast' => 'nullable|string',
            'description' => 'sometimes|required|string',
            'poster_url' => 'nullable|url',
            'backdrop_url' => 'nullable|url',
            'trailer_url' => 'nullable|url',
        ]);

        $departmentFields = [
            'director' => 'directing',
            'writer' => 'writing',
            'cinematographer' => 'cinematography',
            'composer' => 'music',
            'cast' => 'acting',
        ];

        foreach ($departmentFields as $field => $department) {
            if (array_key_exists($field, $validated) && $validated[$field] !== $film->{$field}) {
                $film->people()->wherePivot('department', $department)->detach();
            }
        }

        if (! $user->canApproveContent() && in_array($film->status, ['approved', 'rejected'], true)) {
            $validated['status'] = 'pending';
            $validated['approved_by'] = null;
        } elseif (! $user->canApproveContent()) {
            $validated['approved_by'] = null;
        }

        $film->update($validated);
        $film->syncPeopleFromStrings();

        $message = 'Film bilgileri güncellendi.';
        if (($validated['status'] ?? $film->status) === 'pending' && ! $user->canApproveContent()) {
            $message .= ' Değişiklikler yeniden editör onayına gönderildi.';
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $film->fresh(),
                'message' => $message,
            ]);
        }

        return redirect()->route('dashboard')->with('status', $message);
    }

    /**
     * Store a new director/actor interview linked to a film.
     */
    public function storeInterview(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canSubmitInterviews(), 403, 'Röportaj ekleme yetkiniz bulunmuyor.');

        $validated = $request->validate([
            'film_id' => 'required|exists:films,id',
            'title' => 'required|string|max:255',
            'interviewee_name' => 'required|string|max:255',
            'interviewee_role' => ['required', 'string', Rule::in(['yonetmen', 'oyuncu', 'yapimci'])],
            'excerpt' => 'nullable|string|max:500',
            'content' => 'required|string',
            'video_url' => 'nullable|url',
        ]);

        $person = Person::findOrCreateByName($validated['interviewee_name']);

        $baseSlug = Str::slug($validated['title']) ?: 'roportaj';
        $slug = $baseSlug;
        $counter = 1;
        while (Interview::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $isApproved = $user->canApproveContent();

        $interview = Interview::create([
            'film_id' => $validated['film_id'],
            'person_id' => $person->id,
            'user_id' => $user->id,
            'title' => $validated['title'],
            'slug' => $slug,
            'interviewee_name' => $validated['interviewee_name'],
            'interviewee_role' => $validated['interviewee_role'],
            'excerpt' => $validated['excerpt'] ?: Str::limit(strip_tags($validated['content']), 180),
            'content' => $validated['content'],
            'video_url' => $validated['video_url'] ?? null,
            'status' => $isApproved ? 'approved' : 'pending',
            'approved_by' => $isApproved ? $user->id : null,
            'published_at' => $isApproved ? now() : null,
        ]);

        $message = $isApproved
            ? 'Röportaj başarıyla yayınlandı.'
            : 'Röportaj kaydedildi ve editör onayına gönderildi.';

        Cache::forget('home:interviews');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $interview,
                'message' => $message,
            ], 201);
        }

        return redirect()->route('dashboard')->with('status', $message);
    }

    /**
     * Show the interview edit form.
     */
    public function editInterview(Request $request, Interview $interview): View
    {
        Gate::authorize('update', $interview);

        $interview->load(['film', 'person', 'author']);

        $films = Film::query()
            ->when(! $request->user()->canApproveContent(), function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->where('status', 'approved')
                        ->orWhere('created_by', $request->user()->id);
                });
            })
            ->orderBy('title')
            ->get(['id', 'title', 'year', 'status']);

        return view('dashboard.interviews.edit', [
            'interview' => $interview,
            'films' => $films,
        ]);
    }

    /**
     * Update an existing interview without changing its slug.
     */
    public function updateInterview(Request $request, Interview $interview): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $interview);

        $user = $request->user();

        $validated = $request->validate([
            'film_id' => 'sometimes|required|exists:films,id',
            'title' => 'sometimes|required|string|max:255',
            'interviewee_name' => 'sometimes|required|string|max:255',
            'interviewee_role' => ['sometimes', 'required', 'string', Rule::in(['yonetmen', 'oyuncu', 'yapimci'])],
            'excerpt' => 'nullable|string|max:500',
            'content' => 'sometimes|required|string',
            'video_url' => 'nullable|url',
        ]);

        if (isset($validated['interviewee_name'])) {
            $person = Person::findOrCreateByName($validated['interviewee_name']);
            $validated['person_id'] = $person->id;
        }

        if (array_key_exists('excerpt', $validated) && blank($validated['excerpt'])) {
            $validated['excerpt'] = Str::limit(strip_tags($validated['content'] ?? $interview->content), 180);
        }

        if (! $user->canApproveContent()) {
            $validated['status'] = 'pending';
            $validated['approved_by'] = null;
            $validated['published_at'] = null;
        } elseif (($validated['status'] ?? $interview->status) === 'approved' && ! $interview->published_at) {
            $validated['published_at'] = now();
            $validated['approved_by'] = $interview->approved_by ?? $user->id;
        }

        $interview->update($validated);

        $message = 'Röportaj güncellendi.';
        if (! $user->canApproveContent()) {
            $message .= ' Değişiklikler yeniden editör onayına gönderildi.';
        }

        Cache::forget('home:interviews');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $interview->fresh(),
                'message' => $message,
            ]);
        }

        return redirect()->route('dashboard')->with('status', $message);
    }

    /**
     * Store a new cinema article/essay.
     */
    public function storeArticle(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canSubmitArticles(), 403);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'film_id' => 'nullable|exists:films,id',
            'excerpt' => 'nullable|string|max:500',
            'content' => 'required|string',
            'cover_image' => 'nullable|url',
        ]);

        $baseSlug = Str::slug($validated['title']) ?: 'sinema-yazisi';
        $slug = $baseSlug;
        $counter = 1;
        while (Article::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $wordCount = str_word_count(strip_tags($validated['content']));
        $readingTime = max(2, (int) ceil($wordCount / 180));
        $isApproved = $user->canApproveContent();

        $article = Article::create([
            'user_id' => $user->id,
            'film_id' => $validated['film_id'] ?? null,
            'title' => $validated['title'],
            'slug' => $slug,
            'category' => $validated['category'],
            'excerpt' => $validated['excerpt'] ?: Str::limit(strip_tags($validated['content']), 180),
            'content' => $validated['content'],
            'cover_image' => $validated['cover_image'] ?? null,
            'reading_time' => $readingTime,
            'status' => $isApproved ? 'approved' : 'pending',
            'approved_by' => $isApproved ? $user->id : null,
            'published_at' => $isApproved ? now() : null,
        ]);

        $message = $isApproved
            ? 'Sinema yazısı başarıyla yayınlandı.'
            : 'Sinema yazınız kaydedildi ve editör onayına gönderildi.';

        Cache::forget('home:articles');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $article,
                'message' => $message,
            ], 201);
        }

        return redirect()->route('dashboard')->with('status', $message);
    }

    /**
     * Show the article edit form.
     */
    public function editArticle(Request $request, Article $article): View
    {
        Gate::authorize('update', $article);

        $article->load(['author', 'film']);

        $films = Film::query()
            ->when(! $request->user()->canApproveContent(), function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->where('status', 'approved')
                        ->orWhere('created_by', $request->user()->id);
                });
            })
            ->orderBy('title')
            ->get(['id', 'title', 'year', 'status']);

        return view('dashboard.articles.edit', [
            'article' => $article,
            'films' => $films,
        ]);
    }

    /**
     * Update an existing article without changing its slug.
     */
    public function updateArticle(Request $request, Article $article): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $article);

        $user = $request->user();

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'category' => 'sometimes|required|string|max:100',
            'film_id' => 'nullable|exists:films,id',
            'excerpt' => 'nullable|string|max:500',
            'content' => 'sometimes|required|string',
            'cover_image' => 'nullable|url',
        ]);

        if (array_key_exists('content', $validated)) {
            $wordCount = str_word_count(strip_tags($validated['content']));
            $validated['reading_time'] = max(2, (int) ceil($wordCount / 180));
        }

        if (array_key_exists('excerpt', $validated) && blank($validated['excerpt'])) {
            $validated['excerpt'] = Str::limit(strip_tags($validated['content'] ?? $article->content), 180);
        }

        if (! $user->canApproveContent()) {
            $validated['status'] = 'pending';
            $validated['approved_by'] = null;
            $validated['published_at'] = null;
        } elseif (($validated['status'] ?? $article->status) === 'approved' && ! $article->published_at) {
            $validated['published_at'] = now();
            $validated['approved_by'] = $article->approved_by ?? $user->id;
        }

        $article->update($validated);

        $message = 'Sinema yazısı güncellendi.';
        if (! $user->canApproveContent()) {
            $message .= ' Değişiklikler yeniden editör onayına gönderildi.';
        }

        Cache::forget('home:articles');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $article->fresh(),
                'message' => $message,
            ]);
        }

        return redirect()->route('dashboard')->with('status', $message);
    }

    /**
     * Moderate (approve/reject) submitted content (WebAdmin & Admin only).
     */
    public function moderate(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canApproveContent(), 403, 'İçerik onaylama yetkiniz bulunmuyor.');

        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in(['film', 'interview', 'article', 'review'])],
            'id' => 'required|integer',
            'action' => ['required', 'string', Rule::in(['approve', 'reject'])],
            'note' => [
                Rule::requiredIf(fn () => $request->input('action') === 'reject'),
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $newStatus = $validated['action'] === 'approve' ? 'approved' : 'rejected';
        $note = $validated['note'] ?? null;

        $model = match ($validated['type']) {
            'film' => Film::findOrFail($validated['id']),
            'interview' => Interview::findOrFail($validated['id']),
            'article' => Article::findOrFail($validated['id']),
            'review' => Review::findOrFail($validated['id']),
        };

        $updates = ['status' => $newStatus];
        if (in_array($validated['type'], ['film', 'interview', 'article'], true)) {
            $updates['approved_by'] = $user->id;
        }
        if (in_array($validated['type'], ['interview', 'article'], true) && $newStatus === 'approved') {
            $updates['published_at'] = now();
        }
        if (in_array($validated['type'], ['interview', 'article'], true) && $newStatus === 'rejected') {
            $updates['published_at'] = null;
        }

        $model->update($updates);

        match ($validated['type']) {
            'article' => Cache::forget('home:articles'),
            'interview' => Cache::forget('home:interviews'),
            'film' => Cache::forget('home:awarded'),
            default => null,
        };

        ModerationLog::create([
            'moderatable_type' => $model->getMorphClass(),
            'moderatable_id' => $model->id,
            'moderator_id' => $user->id,
            'action' => $newStatus,
            'note' => $note,
        ]);

        $notificationSent = $this->notifyContentOwner($model, $validated['type'], $newStatus, $note, $user);

        $message = $newStatus === 'approved'
            ? 'İçerik onaylandı ve yayına alındı.'
            : 'İçerik reddedildi.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'status' => $newStatus,
                'notification_sent' => $notificationSent,
                'message' => $message,
            ]);
        }

        return redirect()->route('dashboard')->with('status', $message);
    }

    /**
     * Gönderilebildiyse içerik sahibine moderasyon bildirimi gönderir.
     * Bildirim hatası moderasyonu asla bloke etmez.
     */
    private function notifyContentOwner(object $model, string $type, string $status, ?string $note, User $moderator): bool
    {
        $ownerId = $type === 'film' ? ($model->created_by ?? null) : ($model->user_id ?? null);

        if ($ownerId === null || (int) $ownerId === $moderator->id) {
            return false;
        }

        $owner = User::find($ownerId);
        if (! $owner) {
            return false;
        }

        $title = $type === 'review'
            ? Str::limit(strip_tags($model->content ?? ''), 60)
            : ($model->title ?? 'İçerik');

        $url = $status === 'rejected'
            ? route('dashboard')
            : match ($type) {
                'film' => route('films.show', $model->slug),
                'article' => route('articles.show', $model->slug),
                'interview' => route('interviews.show', $model->slug),
                'review' => $model->film ? route('films.show', $model->film->slug).'#review-'.$model->id : route('dashboard'),
            };

        try {
            $owner->notify(new ContentModeratedNotification(
                contentType: $type,
                contentId: (int) $model->id,
                title: $title,
                status: $status,
                note: $note,
                url: $url,
            ));

            return true;
        } catch (\Throwable $exception) {
            Log::warning('Moderasyon bildirimi gönderilemedi.', ['exception' => $exception->getMessage()]);

            return false;
        }
    }

    /**
     * Add an award to a film (approvers only).
     */
    public function storeAward(Request $request, Film $film): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canApproveContent(), 403, 'Ödül ekleme yetkiniz bulunmuyor.');

        $validated = $request->validate([
            'festival_name' => 'required|string|max:150',
            'award_name' => 'required|string|max:200',
            'year' => 'required|integer|min:1920|max:2030',
            'result' => ['required', Rule::in(['winner', 'nominee', 'official_selection'])],
            'person_id' => 'nullable|integer|exists:people,id',
        ]);

        $award = FilmAward::updateOrCreate([
            'film_id' => $film->id,
            'festival_name' => $validated['festival_name'],
            'award_name' => $validated['award_name'],
            'year' => $validated['year'],
            'result' => $validated['result'],
        ], [
            'person_id' => $validated['person_id'] ?? null,
        ]);

        Cache::forget('home:awarded');

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'data' => $award, 'message' => 'Ödül kaydedildi.'], 201);
        }

        return redirect()->route('dashboard.films.edit', $film)->with('status', 'Ödül kaydedildi.');
    }

    /**
     * Update an existing film award (approvers only; film cannot change).
     */
    public function updateAward(Request $request, FilmAward $award): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canApproveContent(), 403, 'Ödül düzenleme yetkiniz bulunmuyor.');

        $validated = $request->validate([
            'festival_name' => 'sometimes|required|string|max:150',
            'award_name' => 'sometimes|required|string|max:200',
            'year' => 'sometimes|required|integer|min:1920|max:2030',
            'result' => ['sometimes', Rule::in(['winner', 'nominee', 'official_selection'])],
            'person_id' => 'nullable|integer|exists:people,id',
        ]);

        $award->update($validated);

        Cache::forget('home:awarded');

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'data' => $award->fresh(), 'message' => 'Ödül güncellendi.']);
        }

        return redirect()->route('dashboard.films.edit', $award->film_id)->with('status', 'Ödül güncellendi.');
    }

    /**
     * Delete a film award (approvers only).
     */
    public function destroyAward(Request $request, FilmAward $award): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canApproveContent(), 403, 'Ödül silme yetkiniz bulunmuyor.');

        $film = $award->film;
        $award->delete();

        Cache::forget('home:awarded');

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Ödül silindi.']);
        }

        $redirect = $film ? redirect()->route('dashboard.films.edit', $film) : redirect()->route('dashboard');

        return $redirect->with('status', 'Ödül silindi.');
    }

    /**
     * List people for profile editing (approvers only).
     */
    public function peopleIndex(Request $request): View
    {
        Gate::authorize('update', Person::class);

        $search = trim((string) $request->string('q', '')->toString());

        $people = Person::query()
            ->when($search !== '', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('dashboard.people.index', [
            'people' => $people,
            'search' => $search,
        ]);
    }

    /**
     * Show the person profile edit form (approvers only).
     */
    public function editPerson(Request $request, Person $person): View
    {
        Gate::authorize('update', $person);

        $counts = $person->films()
            ->selectRaw('department, COUNT(*) as c')
            ->groupBy('department')
            ->pluck('c', 'department');

        $labels = [
            'directing' => 'Yönetmen',
            'writing' => 'Senarist',
            'cinematography' => 'Görüntü Yönetmeni',
            'music' => 'Besteci',
            'acting' => 'Oyuncu',
        ];

        $filmographyCounts = [];
        foreach ($labels as $department => $label) {
            if (($counts[$department] ?? 0) > 0) {
                $filmographyCounts[$label] = (int) $counts[$department];
            }
        }

        return view('dashboard.people.edit', [
            'person' => $person,
            'filmographyCounts' => $filmographyCounts,
        ]);
    }

    /**
     * Update a person profile without changing the slug (approvers only).
     */
    public function updatePerson(Request $request, Person $person): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $person);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'bio' => 'nullable|string|max:5000',
            'photo_url' => 'nullable|url',
            'birth_date' => 'nullable|date|before:today',
            'country' => 'nullable|string|max:100',
        ]);

        // Slug bilerek korunur: mevcut profil/filmografi bağlantıları kırılmaz.
        unset($validated['slug']);

        $person->update($validated);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'data' => $person->fresh(), 'message' => 'Kişi profili güncellendi.']);
        }

        return redirect()->route('dashboard.people.edit', $person)->with('status', 'Kişi profili güncellendi.');
    }

    /**
     * Add a still image to a film (film owner or approver).
     */
    public function storeStill(Request $request, Film $film): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $film);

        $validated = $request->validate([
            'image_url' => 'required|url',
            'caption' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ]);

        $validated['sort_order'] ??= ((int) $film->stills()->max('sort_order')) + 1;

        $still = $film->stills()->create($validated);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'data' => $still, 'message' => 'Film karesi eklendi.'], 201);
        }

        return redirect()->route('dashboard.films.edit', $film)->with('status', 'Film karesi eklendi.');
    }

    /**
     * Update a film still (film owner or approver).
     */
    public function updateStill(Request $request, FilmStill $still): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $still->film);

        $validated = $request->validate([
            'image_url' => 'sometimes|required|url',
            'caption' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ]);

        $still->update($validated);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'data' => $still->fresh(), 'message' => 'Film karesi güncellendi.']);
        }

        return redirect()->route('dashboard.films.edit', $still->film)->with('status', 'Film karesi güncellendi.');
    }

    /**
     * Delete a film still (film owner or approver).
     */
    public function destroyStill(Request $request, FilmStill $still): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $still->film);

        $film = $still->film;
        $still->delete();

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Film karesi silindi.']);
        }

        return redirect()->route('dashboard.films.edit', $film)->with('status', 'Film karesi silindi.');
    }

    /**
     * Update a user's role (Admin only).
     */
    public function updateUserRole(Request $request, User $targetUser): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canManageUsers(), 403, 'Kullanıcı rolü değiştirme yetkiniz bulunmuyor.');

        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in(UserRole::values())],
        ]);

        $newRole = UserRole::from($validated['role']);
        $targetUser->update([
            'role' => $newRole,
            'is_admin' => in_array($newRole, [UserRole::Admin, UserRole::WebAdmin], true),
        ]);

        $message = "{$targetUser->name} kullanıcısının rolü {$newRole->value} olarak güncellendi.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $targetUser,
                'message' => $message,
            ]);
        }

        return redirect()->route('dashboard')->with('status', $message);
    }

    /**
     * Create a new curated film collection / list from the dashboard.
     */
    public function storeCollection(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
            'film_ids' => 'required|array|min:1',
            'film_ids.*' => 'integer|exists:films,id',
            'curator_note' => 'nullable|string|max:500',
        ]);

        $baseSlug = Str::slug($validated['title']) ?: 'koleksiyon';
        $slug = $baseSlug;
        $counter = 1;
        while (Collection::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $isEditorial = $user->canApproveContent() || $user->role === UserRole::Yonetmen;

        $collection = Collection::create([
            'user_id' => $user->id,
            'title' => $validated['title'],
            'slug' => $slug,
            'description' => $validated['description'],
            'is_editorial' => $isEditorial,
        ]);

        $note = $validated['curator_note'] ?? null;
        foreach (array_values(array_unique($validated['film_ids'])) as $idx => $filmId) {
            $collection->films()->attach($filmId, [
                'position' => $idx + 1,
                'curator_note' => $note ?: "{$user->name} seçkisi.",
            ]);
        }

        $message = 'Film seçkisi (koleksiyon) başarıyla oluşturuldu.';

        Cache::forget('home:collections');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $collection->load('films'),
                'message' => $message,
            ], 201);
        }

        return redirect()->route('collections.show', $collection->slug)->with('status', $message);
    }

    /**
     * Set the "Film of the Day" (Günün Filmi) showcase (WebAdmin & Admin).
     */
    public function setFilmOfTheDay(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canApproveContent(), 403, 'Günün Filmini belirleme yetkiniz bulunmuyor.');

        $validated = $request->validate([
            'film_id' => 'required|exists:films,id',
            'curator_pitch' => 'required|string|max:1000',
        ]);

        Film::query()->where('is_film_of_the_day', true)->update(['is_film_of_the_day' => false]);

        $film = Film::findOrFail($validated['film_id']);
        $film->update([
            'is_film_of_the_day' => true,
            'curator_pitch' => $validated['curator_pitch'],
        ]);

        $message = "{$film->title} 'Günün Filmi' olarak vitrine alındı.";

        Cache::forget('home:fotd');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $film,
                'message' => $message,
            ]);
        }

        return redirect()->route('dashboard')->with('status', $message);
    }

    /**
     * Update the user's biography and 4 Favorite Showcase Films ("Vitrin").
     */
    public function updateProfileShowcase(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $validated = $request->validate([
            'bio' => 'nullable|string|max:1000',
            'favorite_film_ids' => 'nullable|array|max:4',
            'favorite_film_ids.*' => 'integer|exists:films,id',
        ]);

        if (array_key_exists('bio', $validated)) {
            $user->update(['bio' => $validated['bio']]);
        }

        if (isset($validated['favorite_film_ids'])) {
            $syncData = [];
            foreach (array_values(array_unique($validated['favorite_film_ids'])) as $idx => $filmId) {
                if ($idx < 4) {
                    $syncData[$filmId] = ['position' => $idx + 1];
                }
            }
            $user->favoriteFilms()->sync($syncData);
        }

        $message = 'Profil vitrininiz ve biyografiniz güncellendi.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $user->load('favoriteFilms'),
                'message' => $message,
            ]);
        }

        return redirect()->route('profile.show')->with('status', $message);
    }

    /**
     * Display the current user's bookmarked articles and interviews.
     */
    public function bookmarks(Request $request): View
    {
        $user = $request->user();

        $articles = $user->bookmarkedArticles()
            ->with(['author', 'film'])
            ->orderByDesc('article_bookmarks.created_at')
            ->get();

        $interviews = $user->bookmarkedInterviews()
            ->with(['author', 'film', 'person'])
            ->orderByDesc('interview_bookmarks.created_at')
            ->get();

        return view('profile.bookmarks', [
            'articles' => $articles,
            'interviews' => $interviews,
        ]);
    }

    /**
     * Toggle following another member (critic, director, producer, viewer).
     */
    public function toggleFollow(Request $request, User $member): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && $user->id !== $member->id, 403);

        $exists = $user->following()->where('users.id', $member->id)->exists();
        if ($exists) {
            $user->following()->detach($member->id);
            $following = false;
            $message = "{$member->name} takipten çıkarıldı.";
        } else {
            $user->following()->attach($member->id);
            $following = true;
            $message = "{$member->name} takip edilmeye başlandı.";
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'following' => $following,
                'followers_count' => $member->followers()->count(),
                'message' => $message,
            ]);
        }

        return redirect()->route('users.show', $member)->with('status', $message);
    }
}
