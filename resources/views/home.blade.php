@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-background text-text">

    <!-- Header -->
    <header class="border-b border-gray-700 bg-card/50 backdrop-blur py-4 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-primary/20 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"></rect>
                        <line x1="7" y1="2" x2="7" y2="22"></line>
                        <line x1="17" y1="2" x2="17" y2="22"></line>
                        <line x1="2" y1="12" x2="22" y2="12"></line>
                        <line x1="2" y1="7" x2="7" y2="7"></line>
                        <line x1="2" y1="17" x2="7" y2="17"></line>
                        <line x1="17" y1="17" x2="22" y2="17"></line>
                        <line x1="17" y1="7" x2="22" y2="7"></line>
                    </svg>
                </div>
                <h1 class="text-xl font-bold tracking-tight">Cinema Culture</h1>
            </div>

            <div class="flex items-center gap-3">
                <!-- Search -->
                <div class="relative flex items-center">
                    <svg class="absolute left-3 w-4 h-4 text-gray-400 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input 
                        type="text" 
                        placeholder="Film, yönetmen veya tür ara..."
                        id="searchInput"
                        class="bg-gray-800 border border-gray-600 rounded-lg pl-9 pr-4 py-2 text-sm text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-primary w-48 sm:w-64"
                    >
                </div>
                
                <!-- Auth & Nav Buttons -->
                <div class="hidden md:flex items-center gap-2">
                    <a href="{{ route('articles.index') }}" class="btn btn-sm btn-outline">Sinema Yazıları</a>
                    <div id="guestActions" class="flex items-center gap-2 @auth hidden @endauth">
                        <button type="button" class="btn btn-sm btn-outline" onclick="showLoginModal()">Giriş</button>
                        <button type="button" class="btn btn-sm btn-primary" onclick="showRegisterModal()">Kayıt Ol</button>
                    </div>
                    <div id="userActions" class="flex items-center gap-2 @guest hidden @endguest">
                        <a href="{{ route('dashboard') }}" id="dashboardNavBtn" class="btn btn-sm btn-primary">
                            Dashboard (<span id="userRoleDisplay">{{ Auth::user()?->role?->value ?? 'izleyici' }}</span>)
                        </a>
                        <a href="{{ route('profile.show') }}" class="btn btn-sm btn-outline">Arşivim</a>
                        <span class="text-xs text-gray-300"><strong id="userNameDisplay" class="text-white">{{ Auth::user()?->name }}</strong></span>
                        <button type="button" class="btn btn-sm btn-outline" onclick="logout()">Çıkış</button>
                    </div>
                </div>
                
                <!-- Mobile Menu Button -->
                <button type="button" class="md:hidden btn btn-sm btn-primary" onclick="toggleMenu()" aria-label="Menü">☰</button>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="py-8 max-w-7xl mx-auto px-4 space-y-8">
        <!-- Günün Filmi (MUBI Film of the Day Showcase) -->
        @if(isset($filmOfTheDay) && $filmOfTheDay)
            @php
                $fotdRating = $filmOfTheDay->reviews->avg('rating');
            @endphp
            <section class="relative bg-gradient-to-br from-gray-900 via-card to-gray-900 border border-primary/40 rounded-2xl p-6 md:p-8 shadow-xl overflow-hidden">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-center">
                    <div class="md:col-span-3 lg:col-span-2">
                        <a href="{{ route('films.show', $filmOfTheDay->slug) }}" class="block aspect-[2/3] rounded-xl overflow-hidden border border-gray-700 shadow-lg group">
                            <img
                                src="{{ $filmOfTheDay->poster_url ?: 'https://placehold.co/300x450/1e293b/f1f5f9?text=' . urlencode($filmOfTheDay->title) }}"
                                alt="{{ $filmOfTheDay->title }}"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                            >
                        </a>
                    </div>
                    <div class="md:col-span-9 lg:col-span-10 space-y-3">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-xs font-bold uppercase tracking-wider bg-primary text-white px-3 py-1 rounded-full">
                                🌟 Günün Filmi • Küratörün Seçimi
                            </span>
                            @if($filmOfTheDay->year)
                                <span class="text-xs bg-gray-800 border border-gray-700 text-gray-300 px-2.5 py-0.5 rounded-full">{{ $filmOfTheDay->year }}</span>
                            @endif
                            @if($filmOfTheDay->runtime)
                                <span class="text-xs bg-gray-800 border border-gray-700 text-gray-300 px-2.5 py-0.5 rounded-full">⏱ {{ $filmOfTheDay->runtime }} dk</span>
                            @endif
                            @if($fotdRating)
                                <span class="text-xs font-bold bg-secondary/20 text-secondary px-2.5 py-0.5 rounded-full">★ {{ number_format($fotdRating, 1) }}/10</span>
                            @endif
                            @foreach($filmOfTheDay->awards->take(2) as $award)
                                <span class="text-xs bg-amber-500/15 border border-amber-500/40 text-amber-300 px-2.5 py-0.5 rounded-full">
                                    🏆 {{ $award->festival_name }} — {{ $award->award_name }}
                                </span>
                            @endforeach
                        </div>

                        <div>
                            <a href="{{ route('films.show', $filmOfTheDay->slug) }}" class="text-2xl sm:text-3xl font-bold text-white hover:text-primary transition-colors">
                                {{ $filmOfTheDay->title }}
                            </a>
                            <p class="text-xs text-gray-400 mt-1">
                                Yönetmen: <strong class="text-gray-200">{{ $filmOfTheDay->director }}</strong>
                                @if($filmOfTheDay->cinematographer)
                                    • Görüntü Yönetmeni: <strong class="text-gray-200">{{ $filmOfTheDay->cinematographer }}</strong>
                                @endif
                            </p>
                        </div>

                        @if($filmOfTheDay->curator_pitch)
                            <blockquote class="border-l-4 border-primary pl-4 py-1 text-sm text-gray-200 italic bg-gray-900/50 rounded-r-xl pr-4">
                                “{{ $filmOfTheDay->curator_pitch }}”
                            </blockquote>
                        @else
                            <p class="text-sm text-gray-300 line-clamp-2">{{ $filmOfTheDay->description }}</p>
                        @endif

                        <div class="pt-1 flex items-center gap-3 flex-wrap">
                            <a href="{{ route('films.show', $filmOfTheDay->slug) }}" class="btn btn-sm btn-primary">
                                Filmi, Röportajları & Analizleri İncele →
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        @if(isset($collections) && $collections->isNotEmpty())
            <section class="space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-white">Kürasyon Seçkileri</h2>
                        <p class="text-xs text-gray-400">Editoryal sinema koleksiyonları ve tematik seçkiler</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach($collections as $collection)
                        <a
                            href="{{ route('collections.show', $collection->slug) }}"
                            class="bg-card border border-gray-800 hover:border-primary/50 rounded-2xl p-5 flex flex-col justify-between gap-3 transition-all hover:-translate-y-0.5"
                        >
                            <div class="space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-semibold uppercase tracking-wider bg-secondary/20 text-secondary px-2.5 py-0.5 rounded-full">Editoryal Seçki</span>
                                    <span class="text-xs text-gray-400">{{ $collection->films_count }} Film</span>
                                </div>
                                <h3 class="text-base font-bold text-white">{{ $collection->title }}</h3>
                                <p class="text-xs text-gray-300 line-clamp-2">{{ $collection->description }}</p>
                            </div>
                            <span class="text-xs text-primary font-medium">Seçkiyi İncele →</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- Sinema Yazıları & Röportajlar Vitrini -->
        @if((isset($latestArticles) && $latestArticles->isNotEmpty()) || (isset($latestInterviews) && $latestInterviews->isNotEmpty()))
            <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Sinema Yazıları -->
                <div class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-lg font-semibold text-white">✒️ Sinema Yazıları & Dosyalar</h2>
                            <p class="text-xs text-gray-400">Kuramsal incelemeler, yönetmen dünyaları ve film analizleri</p>
                        </div>
                        <a href="{{ route('articles.index') }}" class="text-xs text-primary hover:underline font-medium">Tüm Yazılar →</a>
                    </div>
                    <div class="space-y-3">
                        @forelse($latestArticles as $art)
                            <a href="{{ route('articles.show', $art->slug) }}" class="block bg-gray-800/60 border border-gray-700/60 hover:border-primary/50 rounded-xl p-4 transition-all">
                                <div class="flex items-center justify-between gap-2 text-[11px] mb-1">
                                    <span class="text-primary font-semibold uppercase">{{ $art->category }}</span>
                                    <span class="text-gray-400">{{ $art->reading_time }} dk okuma • {{ $art->author?->name }}</span>
                                </div>
                                <h3 class="font-semibold text-sm text-white hover:text-primary line-clamp-1">{{ $art->title }}</h3>
                                <p class="text-xs text-gray-300 mt-1 line-clamp-2">{{ $art->excerpt }}</p>
                            </a>
                        @empty
                            <p class="text-xs text-gray-400">Henüz sinema yazısı eklenmemiş.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Yönetmen & Oyuncu Röportajları -->
                <div class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-lg font-semibold text-white">🎙️ Yönetmen & Oyuncu Röportajları</h2>
                            <p class="text-xs text-gray-400">Filmlerin yaratıcılarıyla yapılan özel söyleşiler</p>
                        </div>
                    </div>
                    <div class="space-y-3">
                        @forelse($latestInterviews as $intv)
                            <a href="{{ route('interviews.show', $intv->slug) }}" class="block bg-gray-800/60 border border-gray-700/60 hover:border-secondary/50 rounded-xl p-4 transition-all">
                                <div class="flex items-center justify-between gap-2 text-[11px] mb-1">
                                    <span class="text-secondary font-semibold uppercase">🎙️ {{ $intv->interviewee_name }} ({{ ucfirst($intv->interviewee_role) }})</span>
                                    @if($intv->film)
                                        <span class="text-gray-400">🎬 {{ $intv->film->title }}</span>
                                    @endif
                                </div>
                                <h3 class="font-semibold text-sm text-white hover:text-secondary line-clamp-1">{{ $intv->title }}</h3>
                                <p class="text-xs text-gray-300 mt-1 line-clamp-2">{{ $intv->excerpt }}</p>
                            </a>
                        @empty
                            <p class="text-xs text-gray-400">Henüz röportaj eklenmemiş.</p>
                        @endforelse
                    </div>
                </div>
            </section>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Popular Films & Discovery Engine -->
            <div class="lg:col-span-2 bg-card border border-gray-800 rounded-2xl p-6 space-y-5">
                <div class="flex items-center justify-between gap-4 flex-wrap">
                    <div class="flex items-center gap-3 flex-wrap">
                        <h2 id="filmsSectionTitle" class="text-lg font-semibold">Sinema Arşivi & Keşif</h2>
                        <div id="activeFilterContainer" class="hidden items-center gap-2 bg-primary/15 border border-primary/40 text-primary text-xs px-3 py-1 rounded-full">
                            <span id="activeFilterLabel"></span>
                            <a href="{{ route('home') }}" class="hover:text-white font-bold ml-1" title="Filtreyi Temizle">&times; Tümünü Göster</a>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 flex-wrap">
                        <label for="sortSelect" class="text-xs text-gray-400">Sırala:</label>
                        <select
                            id="sortSelect"
                            onchange="window.setFilmSort(this.value)"
                            class="bg-gray-800 border border-gray-700 rounded-lg px-2.5 py-1.5 text-xs text-white focus:outline-none focus:ring-2 focus:ring-primary cursor-pointer"
                        >
                            <option value="latest">Son Eklenenler</option>
                            <option value="rating_desc">★ En Yüksek Puanlılar</option>
                            <option value="year_desc">Yıla Göre (Yeni → Eski)</option>
                            <option value="year_asc">Yıla Göre (Klasik → Yeni)</option>
                            <option value="reviews_desc">En Çok İncelenenler</option>
                            <option value="title_asc">İsme Göre (A → Z)</option>
                        </select>
                        <span id="filmCountBadge" class="text-xs bg-primary/20 text-primary px-2.5 py-1 rounded-full font-medium">Yükleniyor...</span>
                    </div>
                </div>

                <!-- Decade (On Yıl) Explorer Bar -->
                <div class="flex items-center gap-1.5 flex-wrap pb-2 border-b border-gray-800/80">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 mr-1">Dönem:</span>
                    @foreach([
                        '' => 'Tüm Dönemler',
                        '2020' => '2020\'ler',
                        '2010' => '2010\'lar',
                        '2000' => '2000\'ler',
                        '1990' => '1990\'lar',
                        '1980' => '1980\'ler',
                        '1970' => '1970\'ler',
                        '1960' => '1960\'lar',
                        '1950' => '1950\'ler',
                    ] as $decadeCode => $decadeLabel)
                        <button
                            type="button"
                            data-decade-btn="{{ $decadeCode }}"
                            onclick="window.setFilmDecade('{{ $decadeCode }}')"
                            class="px-2.5 py-1 rounded-lg text-xs font-medium transition-all cursor-pointer border {{ $decadeCode === '' ? 'bg-primary text-white border-primary' : 'bg-gray-900 text-gray-300 border-gray-800 hover:border-primary/50 hover:text-white' }}"
                        >
                            {{ $decadeLabel }}
                        </button>
                    @endforeach
                </div>

                <!-- Awarded & Festival Explorer Bar -->
                <div class="flex items-center gap-1.5 flex-wrap pb-2 border-b border-gray-800/80">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 mr-1">Ödüller:</span>
                    <button
                        type="button"
                        data-award-btn="awarded"
                        onclick="window.setFilmAwardFilter('awarded')"
                        class="px-2.5 py-1 rounded-lg text-xs font-medium transition-all cursor-pointer bg-gray-900 text-gray-300 border border-gray-800 hover:border-secondary/60"
                    >
                        🏆 Ödüllü &amp; Festival Filmleri
                    </button>
                    @foreach(['Cannes Film Festivali', 'Akademi Ödülleri (Oscar)', 'Venedik Film Festivali', 'Berlinale'] as $festivalShortcut)
                        <button
                            type="button"
                            data-award-btn="{{ $festivalShortcut }}"
                            onclick="window.setFilmAwardFilter('{{ $festivalShortcut }}')"
                            class="px-2.5 py-1 rounded-lg text-xs font-medium transition-all cursor-pointer bg-gray-900 text-gray-300 border border-gray-800 hover:border-secondary/60"
                        >
                            {{ $festivalShortcut }}
                        </button>
                    @endforeach
                    <a href="{{ route('festivals.index') }}" class="text-xs text-secondary hover:underline ml-1">Festival arşivi →</a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4" id="popularFilms">
                    <!-- Film kartları JavaScript ile yüklenecek -->
                </div>

                <!-- Pagination Controls -->
                <div id="filmsPagination" class="pt-4 border-t border-gray-800/80 flex items-center justify-between gap-4 flex-wrap"></div>
            </div>

            <!-- Latest Reviews -->
            <div class="bg-card border border-gray-800 rounded-2xl p-6">
                <h2 class="text-lg font-semibold mb-4">Son Eleştiriler</h2>
                <div class="space-y-4" id="latestReviews">
                    <!-- Eleştiriler JavaScript ile yüklenecek -->
                </div>
            </div>

            <!-- Awarded & Festival Films -->
            @if($awardedFilms->isNotEmpty())
                <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4" aria-label="Ödüllü ve festival filmleri">
                    <div class="flex items-center justify-between gap-3 flex-wrap">
                        <h2 class="text-lg font-bold text-white">🏆 Ödüllü &amp; Festival Filmleri</h2>
                        <a href="{{ route('festivals.index') }}" class="text-xs text-secondary hover:underline font-medium">Tüm festival arşivi →</a>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        @foreach($awardedFilms as $awardedFilm)
                            <a href="{{ route('films.show', $awardedFilm->slug) }}" class="group bg-gray-800/60 border border-gray-700/60 hover:border-secondary/60 rounded-xl overflow-hidden transition-all">
                                <div class="aspect-[2/3] bg-gray-900 overflow-hidden relative">
                                    <img src="{{ $awardedFilm->poster_url ?: 'https://placehold.co/300x450/1e293b/f1f5f9?text=' . urlencode($awardedFilm->title) }}" alt="{{ $awardedFilm->title }} afişi" class="w-full h-full object-cover" loading="lazy">
                                    <span class="absolute top-2 left-2 bg-secondary/90 text-[10px] font-bold px-1.5 py-0.5 rounded text-white" title="{{ $awardedFilm->latestAward?->festival_name }}">🏆 {{ $awardedFilm->awards_count }}</span>
                                </div>
                                <div class="p-3 space-y-1">
                                    <p class="text-sm font-semibold text-white leading-snug">{{ $awardedFilm->title }}</p>
                                    <p class="text-[11px] text-gray-400">{{ $awardedFilm->year }} • {{ $awardedFilm->latestAward?->festival_name }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

        </div>
    </main>
</div>
@endsection