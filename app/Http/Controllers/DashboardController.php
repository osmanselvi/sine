<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Article;
use App\Models\Collection;
use App\Models\Film;
use App\Models\Interview;
use App\Models\Person;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $films = Film::query()->orderBy('title')->get(['id', 'title', 'year', 'director', 'status']);

        $pendingFilms = $user->canApproveContent()
            ? Film::where('status', 'pending')->latest()->get()
            : Film::where('created_by', $user->id)->latest()->get();

        $pendingInterviews = $user->canApproveContent()
            ? Interview::with(['film', 'author'])->where('status', 'pending')->latest()->get()
            : Interview::with('film')->where('user_id', $user->id)->latest()->get();

        $pendingArticles = $user->canApproveContent()
            ? Article::with(['film', 'author'])->where('status', 'pending')->latest()->get()
            : Article::with('film')->where('user_id', $user->id)->latest()->get();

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
        ]);

        $newStatus = $validated['action'] === 'approve' ? 'approved' : 'rejected';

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

        $model->update($updates);

        $message = $newStatus === 'approved'
            ? 'İçerik onaylandı ve yayına alındı.'
            : 'İçerik reddedildi.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'status' => $newStatus,
                'message' => $message,
            ]);
        }

        return redirect()->route('dashboard')->with('status', $message);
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
