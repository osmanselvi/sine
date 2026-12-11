@extends('layouts.app')

@section('title', $user->name . ' - Sinema Arşivim | Cinema Culture')

@section('content')
<div class="min-h-screen bg-background text-text">

    <header class="border-b border-gray-700 bg-card/50 backdrop-blur py-4 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 flex items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-primary/20 flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"></rect>
                            <line x1="7" y1="2" x2="7" y2="22"></line>
                            <line x1="17" y1="2" x2="17" y2="22"></line>
                            <line x1="2" y1="12" x2="22" y2="12"></line>
                        </svg>
                    </div>
                    <span class="text-xl font-bold tracking-tight text-white">Cinema Culture</span>
                </a>
                <span class="text-gray-600">/</span>
                <span class="text-sm text-gray-300">Kişisel Sinema Belleği</span>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('profile.bookmarks') }}" class="btn btn-sm btn-outline">🔖 Kaydedilenler</a>
                <a href="{{ route('home') }}" class="btn btn-sm btn-primary">← Ana Sayfa</a>
            </div>
        </div>
    </header>

    <main class="py-8 max-w-7xl mx-auto px-4 space-y-10">

        @if(session('status'))
            <div class="bg-emerald-500/15 border border-emerald-500/40 text-emerald-300 px-4 py-3 rounded-xl text-sm font-medium">
                ✓ {{ session('status') }}
            </div>
        @endif

        <!-- Profile Summary -->
        <section class="bg-card border border-gray-800 rounded-2xl p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6">
            <div class="space-y-2">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-xs font-semibold uppercase tracking-wider bg-primary/20 text-primary px-3 py-0.5 rounded-full">
                        {{ $user->role?->label() ?? 'İzleyici' }}
                    </span>
                    <a href="{{ route('users.show', $user) }}" class="text-xs text-primary hover:underline font-medium">
                        🔗 Herkese Açık Profilimi Gör →
                    </a>
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold text-white">{{ $user->name }}</h1>
                <p class="text-sm text-gray-400">{{ $user->email }}</p>
                @if($user->bio)
                    <p class="text-xs text-gray-300 max-w-2xl">{{ $user->bio }}</p>
                @endif
            </div>
            <div class="flex items-center gap-4 flex-wrap">
                <div class="bg-gray-800/80 border border-gray-700 rounded-xl px-4 py-2.5 text-center">
                    <div class="text-xl font-bold text-success">{{ $diaryLogs->count() }}</div>
                    <div class="text-xs text-gray-400">İzlenen Film (Günlük)</div>
                </div>
                <div class="bg-gray-800/80 border border-gray-700 rounded-xl px-4 py-2.5 text-center">
                    <div class="text-xl font-bold text-primary">{{ $watchlist->count() }}</div>
                    <div class="text-xs text-gray-400">İzleme Listesi</div>
                </div>
                <div class="bg-gray-800/80 border border-gray-700 rounded-xl px-4 py-2.5 text-center">
                    <div class="text-xl font-bold text-secondary">{{ $userReviews->count() }}</div>
                    <div class="text-xs text-gray-400">Yazılan Eleştiri</div>
                </div>
            </div>
        </section>

        <!-- Four Favorites Showcase ("Vitrin 4 Film") & Bio Editor -->
        <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-5">
            <div class="flex items-center justify-between gap-4 flex-wrap">
                <div>
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-secondary">Letterboxd & MUBI Tarzı Kişisel Kanon</span>
                    <h2 class="text-lg font-bold text-white">🌟 Favori 4 Film Vitrinim & Biyografi</h2>
                </div>
            </div>

            @if(isset($favoriteFilms) && $favoriteFilms->isNotEmpty())
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    @foreach($favoriteFilms as $favFilm)
                        <a href="{{ route('films.show', $favFilm->slug) }}" class="group bg-gray-800/60 border border-gray-700/60 hover:border-secondary/60 rounded-xl overflow-hidden flex flex-col">
                            <div class="aspect-[2/3] bg-gray-900 overflow-hidden relative">
                                <img
                                    src="{{ $favFilm->poster_url ?: 'https://placehold.co/300x450/1e293b/f1f5f9?text=' . urlencode($favFilm->title) }}"
                                    alt="{{ $favFilm->title }}"
                                    class="w-full h-full object-cover"
                                >
                                <span class="absolute top-2 left-2 bg-secondary/90 text-black text-[10px] font-bold px-2 py-0.5 rounded">#{{ $loop->iteration }}</span>
                            </div>
                            <div class="p-3">
                                <h3 class="text-xs font-semibold text-white group-hover:text-secondary line-clamp-1">{{ $favFilm->title }}</h3>
                                <p class="text-[11px] text-gray-400 mt-0.5">{{ $favFilm->year }} • {{ $favFilm->director }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif

            @if(isset($allFilms) && $allFilms->isNotEmpty())
                <form method="POST" action="{{ route('profile.showcase.update') }}" class="bg-gray-900/60 border border-gray-800 rounded-xl p-4 space-y-4 text-sm">
                    @csrf
                    <div>
                        <label class="block text-xs text-gray-300 mb-1">Kısa Sinema Biyografiniz / Manifestonuz</label>
                        <textarea name="bio" rows="2" placeholder="Sinema anlayışınız, favori yönetmenleriniz veya eleştiri yaklaşımınız..." class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white text-xs">{{ $user->bio }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-300 mb-2">Vitrin İçin En Fazla 4 Favori Film Seçin</label>
                        @php
                            $selectedFavIds = isset($favoriteFilms) ? $favoriteFilms->pluck('id')->all() : [];
                        @endphp
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
                            @for($slot = 0; $slot < 4; $slot++)
                                <select name="favorite_film_ids[]" class="bg-gray-900 border border-gray-700 rounded-lg px-2.5 py-2 text-xs text-white">
                                    <option value="">— {{ $slot + 1 }}. Favori Film —</option>
                                    @foreach($allFilms as $fItem)
                                        <option value="{{ $fItem->id }}" {{ ($selectedFavIds[$slot] ?? null) === $fItem->id ? 'selected' : '' }}>
                                            {{ $fItem->title }} ({{ $fItem->year }})
                                        </option>
                                    @endforeach
                                </select>
                            @endfor
                        </div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary">Vitrinimi ve Biyografimi Kaydet</button>
                </form>
            @endif
        </section>

        <!-- Watchlist -->
        <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
            <h2 class="text-lg font-semibold text-white">İzleme Listem (Watchlist)</h2>
            @if($watchlist->isNotEmpty())
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-4">
                    @foreach($watchlist as $film)
                        <a href="{{ route('films.show', $film->slug) }}" class="group bg-gray-800/60 border border-gray-700/60 rounded-xl overflow-hidden hover:-translate-y-1 transition-all flex flex-col">
                            <div class="aspect-[2/3] bg-gray-900 overflow-hidden">
                                <img
                                    src="{{ $film->poster_url ?: 'https://placehold.co/300x450/1e293b/f1f5f9?text=' . urlencode($film->title) }}"
                                    alt="{{ $film->title }}"
                                    class="w-full h-full object-cover"
                                >
                            </div>
                            <div class="p-3">
                                <h3 class="text-xs font-semibold text-white group-hover:text-primary line-clamp-1">{{ $film->title }}</h3>
                                <p class="text-[11px] text-gray-400 mt-0.5">{{ $film->year }} • {{ $film->director }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-400">İzleme listenizde henüz film bulunmuyor. Film detay sayfalarından "+ İzleme Listesi" butonuna tıklayarak ekleyebilirsiniz.</p>
            @endif
        </section>

        <!-- Watched Diary -->
        <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
            <h2 class="text-lg font-semibold text-white">Seyir Günlüğüm (Diary)</h2>
            @if($diaryLogs->isNotEmpty())
                <div class="divide-y divide-gray-800">
                    @foreach($diaryLogs as $log)
                        @if($log->film)
                            <div class="py-3 flex items-center justify-between gap-4">
                                <div class="flex items-center gap-3">
                                    <span class="text-xs font-mono text-gray-400 bg-gray-800 px-2.5 py-1 rounded">
                                        {{ $log->watched_at?->format('Y-m-d') ?? $log->created_at->format('Y-m-d') }}
                                    </span>
                                    <a href="{{ route('films.show', $log->film->slug) }}" class="font-medium text-sm text-white hover:text-primary">
                                        {{ $log->film->title }}
                                    </a>
                                    <span class="text-xs text-gray-400">({{ $log->film->year }})</span>
                                </div>
                                <span class="text-xs text-success bg-success/15 px-2.5 py-1 rounded-full">✓ İzlendi</span>
                            </div>
                        @endif
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-400">Henüz seyir günlüğünüze bir film kaydetmediniz.</p>
            @endif
        </section>

    </main>
</div>
@endsection
