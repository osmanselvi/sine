@extends('layouts.app')

@section('title', $member->name . ' (' . ($member->role?->label() ?? 'Üye') . ') | Cinema Culture')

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
                <span class="text-sm text-gray-300">Sinema Topluluğu & Profil</span>
            </div>

            <div class="flex items-center gap-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline">Dashboard</a>
                @endauth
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

        <!-- Public Profile Hero -->
        <section class="bg-card border border-gray-800 rounded-2xl p-6 md:p-8 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div class="space-y-3 max-w-3xl">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-xs font-semibold uppercase tracking-wider bg-primary/20 text-primary px-3 py-1 rounded-full">
                        {{ $member->role?->label() ?? 'İzleyici & Eleştirmen' }}
                    </span>
                    <span class="text-xs text-gray-400">Takipçi: <strong class="text-white">{{ $followersCount }}</strong></span>
                    <span class="text-gray-600">•</span>
                    <span class="text-xs text-gray-400">Takip Edilen: <strong class="text-white">{{ $followingCount }}</strong></span>
                </div>

                <h1 class="text-3xl font-bold text-white">{{ $member->name }}</h1>

                @if($member->bio)
                    <p class="text-gray-200 text-sm leading-relaxed">{{ $member->bio }}</p>
                @else
                    <p class="text-gray-400 text-sm">{{ $member->role?->description() }}</p>
                @endif

                @auth
                    @if(auth()->id() !== $member->id)
                        <form method="POST" action="{{ route('users.follow', $member) }}" class="pt-1">
                            @csrf
                            <button type="submit" class="btn btn-sm {{ $isFollowing ? 'btn-outline' : 'btn-primary' }}">
                                {{ $isFollowing ? '✓ Takip Ediliyor (Takibi Bırak)' : '+ Takip Et' }}
                            </button>
                        </form>
                    @else
                        <div class="pt-1">
                            <a href="{{ route('profile.show') }}" class="btn btn-sm btn-outline">Vitrinimi & Profilimi Düzenle →</a>
                        </div>
                    @endif
                @endauth
            </div>

            <div class="grid grid-cols-3 gap-3 shrink-0">
                <div class="bg-gray-800/80 border border-gray-700 rounded-xl px-4 py-3 text-center">
                    <div class="text-xl font-bold text-primary">{{ $articles->count() }}</div>
                    <div class="text-[11px] text-gray-400">Sinema Yazısı</div>
                </div>
                <div class="bg-gray-800/80 border border-gray-700 rounded-xl px-4 py-3 text-center">
                    <div class="text-xl font-bold text-secondary">{{ $interviews->count() }}</div>
                    <div class="text-[11px] text-gray-400">Röportaj</div>
                </div>
                <div class="bg-gray-800/80 border border-gray-700 rounded-xl px-4 py-3 text-center">
                    <div class="text-xl font-bold text-emerald-400">{{ $reviews->count() }}</div>
                    <div class="text-[11px] text-gray-400">Film Eleştirisi</div>
                </div>
            </div>
        </section>

        <!-- Four Favorites Showcase ("Vitrin 4 Film") -->
        @if($favoriteFilms->isNotEmpty())
            <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
                <div>
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-secondary">Kişisel Kanon</span>
                    <h2 class="text-lg font-bold text-white">🌟 Favori 4 Film Vitrini</h2>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    @foreach($favoriteFilms as $favFilm)
                        <a href="{{ route('films.show', $favFilm->slug) }}" class="group bg-gray-800/60 border border-gray-700/60 hover:border-secondary/60 rounded-xl overflow-hidden hover:-translate-y-1 transition-all flex flex-col">
                            <div class="aspect-[2/3] bg-gray-900 overflow-hidden relative">
                                <img
                                    src="{{ $favFilm->poster_url ?: 'https://placehold.co/300x450/1e293b/f1f5f9?text=' . urlencode($favFilm->title) }}"
                                    alt="{{ $favFilm->title }}"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                >
                                <span class="absolute top-2 left-2 bg-secondary/90 text-black text-[10px] font-bold px-2 py-0.5 rounded">#{{ $loop->iteration }}</span>
                            </div>
                            <div class="p-3">
                                <h3 class="text-sm font-semibold text-white group-hover:text-secondary line-clamp-1">{{ $favFilm->title }}</h3>
                                <p class="text-xs text-gray-400 mt-0.5">{{ $favFilm->year }} • {{ $favFilm->director }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- Articles & Interviews by Member -->
        @if($articles->isNotEmpty() || $interviews->isNotEmpty())
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                @if($articles->isNotEmpty())
                    <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
                        <h2 class="text-lg font-semibold text-white">✒️ Kaleme Aldığı Sinema Yazıları ({{ $articles->count() }})</h2>
                        <div class="space-y-3">
                            @foreach($articles as $art)
                                <a href="{{ route('articles.show', $art->slug) }}" class="block bg-gray-800/60 border border-gray-700/60 hover:border-primary/50 rounded-xl p-4 transition-all">
                                    <div class="flex items-center justify-between text-xs text-gray-400 mb-1">
                                        <span class="text-primary font-semibold uppercase">{{ $art->category }}</span>
                                        <span>{{ $art->reading_time }} dk okuma</span>
                                    </div>
                                    <h3 class="font-bold text-sm text-white">{{ $art->title }}</h3>
                                    <p class="text-xs text-gray-300 mt-1 line-clamp-2">{{ $art->excerpt }}</p>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if($interviews->isNotEmpty())
                    <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
                        <h2 class="text-lg font-semibold text-white">🎙️ Yaptığı & Eklediği Röportajlar ({{ $interviews->count() }})</h2>
                        <div class="space-y-3">
                            @foreach($interviews as $intv)
                                <a href="{{ route('interviews.show', $intv->slug) }}" class="block bg-gray-800/60 border border-gray-700/60 hover:border-secondary/50 rounded-xl p-4 transition-all">
                                    <div class="flex items-center justify-between text-xs text-gray-400 mb-1">
                                        <span class="text-secondary font-semibold uppercase">{{ $intv->interviewee_name }}</span>
                                        @if($intv->film)
                                            <span>🎬 {{ $intv->film->title }}</span>
                                        @endif
                                    </div>
                                    <h3 class="font-bold text-sm text-white">{{ $intv->title }}</h3>
                                    <p class="text-xs text-gray-300 mt-1 line-clamp-2">{{ $intv->excerpt }}</p>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>
        @endif

        <!-- Member's Curated Collections -->
        @if($collections->isNotEmpty())
            <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
                <h2 class="text-lg font-semibold text-white">🎞️ Hazırladığı Film Seçkileri ({{ $collections->count() }})</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach($collections as $col)
                        <a href="{{ route('collections.show', $col->slug) }}" class="bg-gray-800/60 border border-gray-700/60 hover:border-primary/50 rounded-xl p-4 space-y-2 transition-all">
                            <div class="flex items-center justify-between text-xs text-gray-400">
                                <span class="text-primary font-semibold uppercase">Seçki</span>
                                <span>{{ $col->films_count }} Film</span>
                            </div>
                            <h3 class="font-bold text-sm text-white">{{ $col->title }}</h3>
                            <p class="text-xs text-gray-300 line-clamp-2">{{ $col->description }}</p>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- Member's Film Reviews -->
        <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
            <h2 class="text-lg font-semibold text-white">💬 Film Eleştirileri ({{ $reviews->count() }})</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @forelse($reviews as $rev)
                    <div class="bg-gray-800/60 border border-gray-700/60 rounded-xl p-4 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            @if($rev->film)
                                <a href="{{ route('films.show', $rev->film->slug) }}" class="font-bold text-sm text-white hover:text-primary">
                                    🎬 {{ $rev->film->title }} ({{ $rev->film->year }})
                                </a>
                            @endif
                            <span class="bg-secondary/20 text-secondary text-xs font-bold px-2.5 py-0.5 rounded">★ {{ $rev->rating }}/10</span>
                        </div>
                        <p class="text-xs text-gray-200 leading-relaxed">{{ $rev->content }}</p>
                    </div>
                @empty
                    <p class="text-xs text-gray-400">Henüz film eleştirisi bulunmuyor.</p>
                @endforelse
            </div>
        </section>

    </main>
</div>
@endsection
