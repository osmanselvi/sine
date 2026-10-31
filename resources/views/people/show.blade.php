@extends('layouts.app')

@section('title', $person->name . ' - Filmografi | Cinema Culture')

@section('content')
<div class="min-h-screen bg-background text-text">

    <!-- Header -->
    <header class="border-b border-gray-700 bg-card/50 backdrop-blur py-4 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 flex items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <a href="{{ route('home') }}" class="flex items-center gap-3 group">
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
                <span class="text-sm text-gray-300">Sanatçı & Yönetmen Filmografisi</span>
            </div>

            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('profile.show') }}" class="btn btn-sm btn-outline">Arşivim</a>
                @endauth
                <a href="{{ route('home') }}" class="btn btn-sm btn-primary">← Ana Sayfa</a>
            </div>
        </div>
    </header>

    <main class="py-8 max-w-7xl mx-auto px-4 space-y-10">

        <!-- Person Hero -->
        <section class="bg-card border border-gray-800 rounded-2xl p-6 md:p-8 flex flex-col md:flex-row items-start justify-between gap-6">
            <div class="flex flex-col sm:flex-row items-start gap-6 max-w-4xl">
                @if($person->photo_url)
                    <img
                        src="{{ $person->photo_url }}"
                        alt="{{ $person->name }}"
                        onerror="this.onerror=null;this.src='https://placehold.co/240x320/1e293b/f1f5f9?text=' + encodeURIComponent('{{ $person->name }}');"
                        class="w-28 h-36 sm:w-32 sm:h-44 object-cover rounded-xl border border-gray-700 shadow-lg shrink-0"
                    >
                @endif
                <div class="space-y-3">
                    <div class="flex items-center gap-2 flex-wrap">
                        @if($directedFilms->isNotEmpty())
                            <span class="text-xs font-semibold uppercase tracking-wider bg-primary/20 text-primary px-3 py-1 rounded-full">Yönetmen</span>
                        @endif
                        @if(isset($writtenFilms) && $writtenFilms->isNotEmpty())
                            <span class="text-xs font-semibold uppercase tracking-wider bg-purple-500/20 text-purple-300 px-3 py-1 rounded-full">Senarist</span>
                        @endif
                        @if(isset($shotFilms) && $shotFilms->isNotEmpty())
                            <span class="text-xs font-semibold uppercase tracking-wider bg-amber-500/20 text-amber-300 px-3 py-1 rounded-full">Görüntü Yönetmeni</span>
                        @endif
                        @if(isset($composedFilms) && $composedFilms->isNotEmpty())
                            <span class="text-xs font-semibold uppercase tracking-wider bg-emerald-500/20 text-emerald-300 px-3 py-1 rounded-full">Besteci</span>
                        @endif
                        @if($actedFilms->isNotEmpty())
                            <span class="text-xs font-semibold uppercase tracking-wider bg-secondary/20 text-secondary px-3 py-1 rounded-full">Oyuncu</span>
                        @endif
                        @if($person->country)
                            <span class="text-xs bg-gray-800 border border-gray-700 text-gray-300 px-3 py-1 rounded-full">🌍 {{ $person->country }}</span>
                        @endif
                        @if($person->birth_date)
                            <span class="text-xs bg-gray-800 border border-gray-700 text-gray-300 px-3 py-1 rounded-full">🎂 {{ $person->birth_date->format('Y') }}</span>
                        @endif
                    </div>
                    <h1 class="text-3xl sm:text-4xl font-bold text-white">{{ $person->name }}</h1>
                    @if($person->bio)
                        <p class="text-gray-200 text-sm leading-relaxed">{{ $person->bio }}</p>
                    @else
                        <p class="text-gray-400 text-sm">
                            {{ $person->name }} sanatçısının yönettiği, yazdığı ve rol aldığı tüm filmlerin sinema kültür arşivi.
                        </p>
                    @endif

                    @if(isset($awards) && $awards->isNotEmpty())
                        <div class="pt-2 flex flex-wrap gap-2">
                            @foreach($awards as $award)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-500/15 border border-amber-500/40 text-xs text-amber-300">
                                    🏆 <strong>{{ $award->festival_name }} ({{ $award->year }}):</strong> {{ $award->award_name }}
                                    @if($award->film)
                                        <span class="text-gray-300">— {{ $award->film->title }}</span>
                                    @endif
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-3 flex-wrap shrink-0">
                <div class="bg-gray-800/80 border border-gray-700 rounded-xl px-4 py-3 text-center">
                    <div class="text-2xl font-bold text-primary">{{ $directedFilms->count() }}</div>
                    <div class="text-xs text-gray-400">Yönetmenlik</div>
                </div>
                <div class="bg-gray-800/80 border border-gray-700 rounded-xl px-4 py-3 text-center">
                    <div class="text-2xl font-bold text-secondary">{{ $actedFilms->count() }}</div>
                    <div class="text-xs text-gray-400">Oyunculuk</div>
                </div>
                @if((isset($writtenFilms) && $writtenFilms->isNotEmpty()) || (isset($shotFilms) && $shotFilms->isNotEmpty()) || (isset($composedFilms) && $composedFilms->isNotEmpty()))
                    <div class="bg-gray-800/80 border border-gray-700 rounded-xl px-4 py-3 text-center">
                        <div class="text-2xl font-bold text-emerald-400">{{ ($writtenFilms->count() ?? 0) + ($shotFilms->count() ?? 0) + ($composedFilms->count() ?? 0) }}</div>
                        <div class="text-xs text-gray-400">Senaryo / Teknik Ekip</div>
                    </div>
                @endif
            </div>
        </section>

        <!-- Directed Films -->
        @if($directedFilms->isNotEmpty())
            <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
                <h2 class="text-lg font-semibold text-white">Yönettiği Filmler ({{ $directedFilms->count() }})</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                    @foreach($directedFilms as $film)
                        <a
                            href="{{ route('films.show', $film->slug) }}"
                            class="group bg-gray-800/60 border border-gray-700/60 hover:border-primary/50 rounded-xl overflow-hidden hover:-translate-y-1 transition-all duration-200 flex flex-col"
                        >
                            <div class="aspect-[2/3] bg-gray-900 overflow-hidden relative">
                                <img
                                    src="{{ $film->poster_url ?: 'https://placehold.co/300x450/1e293b/f1f5f9?text=' . urlencode($film->title) }}"
                                    alt="{{ $film->title }}"
                                    loading="lazy"
                                    onerror="this.onerror=null;this.src='https://placehold.co/300x450/1e293b/f1f5f9?text=Cinema';"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                >
                                @if($film->year)
                                    <span class="absolute top-2 right-2 bg-black/75 text-xs px-2 py-0.5 rounded text-gray-200">{{ $film->year }}</span>
                                @endif
                            </div>
                            <div class="p-3">
                                <h3 class="font-medium text-sm text-white group-hover:text-primary transition-colors line-clamp-1">{{ $film->title }}</h3>
                                <p class="text-gray-400 text-xs mt-1">{{ $film->genre }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- Acted Films -->
        @if($actedFilms->isNotEmpty())
            <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
                <h2 class="text-lg font-semibold text-white">Rol Aldığı Filmler ({{ $actedFilms->count() }})</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                    @foreach($actedFilms as $film)
                        <a
                            href="{{ route('films.show', $film->slug) }}"
                            class="group bg-gray-800/60 border border-gray-700/60 hover:border-primary/50 rounded-xl overflow-hidden hover:-translate-y-1 transition-all duration-200 flex flex-col"
                        >
                            <div class="aspect-[2/3] bg-gray-900 overflow-hidden relative">
                                <img
                                    src="{{ $film->poster_url ?: 'https://placehold.co/300x450/1e293b/f1f5f9?text=' . urlencode($film->title) }}"
                                    alt="{{ $film->title }}"
                                    loading="lazy"
                                    onerror="this.onerror=null;this.src='https://placehold.co/300x450/1e293b/f1f5f9?text=Cinema';"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                >
                                @if($film->year)
                                    <span class="absolute top-2 right-2 bg-black/75 text-xs px-2 py-0.5 rounded text-gray-200">{{ $film->year }}</span>
                                @endif
                            </div>
                            <div class="p-3">
                                <h3 class="font-medium text-sm text-white group-hover:text-primary transition-colors line-clamp-1">{{ $film->title }}</h3>
                                @if(!empty($film->pivot?->character_name))
                                    <p class="text-xs text-secondary font-medium mt-0.5">Rol: {{ $film->pivot->character_name }}</p>
                                @endif
                                <p class="text-gray-400 text-xs mt-1">{{ $film->director }} • {{ $film->genre }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- Written / Cinematography / Music Credits -->
        @foreach([
            ['title' => '✒️ Senaryosunu Yazdığı Filmler', 'items' => $writtenFilms ?? collect()],
            ['title' => '🎥 Görüntü Yönetmenliğini Yaptığı Filmler', 'items' => $shotFilms ?? collect()],
            ['title' => '🎼 Özgün Müziğini Bestelediği Filmler', 'items' => $composedFilms ?? collect()],
        ] as $crewSection)
            @if($crewSection['items']->isNotEmpty())
                <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-white">{{ $crewSection['title'] }} ({{ $crewSection['items']->count() }})</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                        @foreach($crewSection['items'] as $film)
                            <a
                                href="{{ route('films.show', $film->slug) }}"
                                class="group bg-gray-800/60 border border-gray-700/60 hover:border-primary/50 rounded-xl overflow-hidden hover:-translate-y-1 transition-all duration-200 flex flex-col"
                            >
                                <div class="aspect-[2/3] bg-gray-900 overflow-hidden relative">
                                    <img
                                        src="{{ $film->poster_url ?: 'https://placehold.co/300x450/1e293b/f1f5f9?text=' . urlencode($film->title) }}"
                                        alt="{{ $film->title }}"
                                        loading="lazy"
                                        onerror="this.onerror=null;this.src='https://placehold.co/300x450/1e293b/f1f5f9?text=Cinema';"
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                    >
                                    @if($film->year)
                                        <span class="absolute top-2 right-2 bg-black/75 text-xs px-2 py-0.5 rounded text-gray-200">{{ $film->year }}</span>
                                    @endif
                                </div>
                                <div class="p-3">
                                    <h3 class="font-medium text-sm text-white group-hover:text-primary transition-colors line-clamp-1">{{ $film->title }}</h3>
                                    <p class="text-gray-400 text-xs mt-1">{{ $film->director }} • {{ $film->genre }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach

        <!-- Interviews with this Person -->
        @if(isset($interviews) && $interviews->isNotEmpty())
            <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
                <h2 class="text-lg font-semibold text-white">🎙️ {{ $person->name }} Röportajları ({{ $interviews->count() }})</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($interviews as $intv)
                        <a href="{{ route('interviews.show', $intv->slug) }}" class="bg-gray-800/60 border border-gray-700/60 hover:border-secondary/60 rounded-xl p-4 space-y-2 transition-all">
                            <div class="flex items-center justify-between text-xs text-gray-400">
                                <span class="text-secondary font-semibold uppercase">{{ $intv->interviewee_role }} Söyleşisi</span>
                                @if($intv->film)
                                    <span>🎬 {{ $intv->film->title }}</span>
                                @endif
                            </div>
                            <h3 class="font-bold text-sm text-white">{{ $intv->title }}</h3>
                            <p class="text-xs text-gray-300 line-clamp-2">{{ $intv->excerpt }}</p>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

    </main>
</div>
@endsection
