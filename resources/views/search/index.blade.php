@extends('layouts.app')

@section('title', $query !== '' ? 'Arama: ' . $query . ' | Cinema Culture' : 'Arama | Cinema Culture')

@section('meta')
    <meta name="robots" content="noindex, follow">
@endsection

@section('content')
<div class="min-h-screen bg-background text-text">
    <main class="py-8 max-w-6xl mx-auto px-4 space-y-8">
        <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
            <h1 class="text-2xl font-bold text-white">
                @if($query !== '')
                    “{{ $query }}” için arama sonuçları
                @else
                    Arama
                @endif
            </h1>

            <form method="GET" action="{{ route('search.index') }}" role="search" aria-label="Sitede ara" class="flex items-center gap-2 max-w-xl">
                <input
                    type="search"
                    name="q"
                    value="{{ $query }}"
                    placeholder="Film, kişi, yazı, röportaj veya seçki ara..."
                    aria-label="Arama metni"
                    class="flex-1 bg-gray-900 border border-gray-700 rounded-lg px-3 py-2.5 text-sm text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-primary"
                >
                <button type="submit" class="btn btn-primary text-sm">Ara</button>
            </form>

            @if($query === '')
                <p class="text-sm text-gray-400">Aramak için bir şey yazın. En az 2 karakter girin.</p>
            @elseif(mb_strlen($query) < 2)
                <p class="text-sm text-gray-400">Aramanın en az 2 karakter olması gerekir.</p>
            @endif

            <nav class="flex items-center gap-2 flex-wrap text-xs" aria-label="Arama türü filtreleri">
                @foreach(['all' => 'Tümü', 'film' => 'Filmler', 'person' => 'Kişiler', 'article' => 'Yazılar', 'interview' => 'Röportajlar', 'collection' => 'Seçkiler'] as $value => $label)
                    <a
                        href="{{ $query !== '' ? route('search.index', ['q' => $query, 'type' => $value]) : route('search.index', ['type' => $value]) }}"
                        aria-current="{{ $type === $value ? 'page' : 'false' }}"
                        class="px-3 py-1.5 rounded-lg font-medium transition-colors {{ $type === $value ? 'bg-primary text-white' : 'bg-gray-900 text-gray-300 border border-gray-700 hover:border-primary/50' }}"
                    >{{ $label }}</a>
                @endforeach
            </nav>
        </section>

        @php
            $groupMeta = [
                'films' => ['label' => '🎬 Filmler', 'badge' => 'Film'],
                'people' => ['label' => '👤 Kişiler', 'badge' => 'Kişi'],
                'articles' => ['label' => '✍ Sinema Yazıları', 'badge' => 'Yazı'],
                'interviews' => ['label' => '🎙️ Röportajlar', 'badge' => 'Röportaj'],
                'collections' => ['label' => '🗂️ Seçkiler', 'badge' => 'Seçki'],
            ];
            $totalResults = collect($groups)->sum(fn ($g) => $g['total']);
        @endphp

        @if($query !== '' && mb_strlen($query) >= 2 && $totalResults === 0)
            <section class="bg-card border border-gray-800 rounded-2xl p-8 text-center space-y-3">
                <p class="text-lg font-semibold text-white">Sonuç bulunamadı</p>
                <p class="text-sm text-gray-400">“{{ $query }}” için eşleşen kayıt yok. Farklı bir yazım deneyin.</p>
            </section>

            @if($popularFilms->isNotEmpty() || $latestArticles->isNotEmpty())
                <section class="space-y-4">
                    <h2 class="text-lg font-bold text-white">Öneriler</h2>
                    @if($popularFilms->isNotEmpty())
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                            @foreach($popularFilms as $film)
                                <a href="{{ route('films.show', $film->slug) }}" class="bg-card border border-gray-800 hover:border-primary/50 rounded-xl overflow-hidden transition-colors">
                                    @if($film->poster_url)
                                        <img src="{{ $film->poster_url }}" alt="{{ $film->title }} afişi" class="w-full aspect-[2/3] object-cover" loading="lazy">
                                    @endif
                                    <div class="p-3">
                                        <p class="text-sm font-semibold text-white">{{ $film->title }}</p>
                                        <p class="text-xs text-gray-400">{{ $film->year }} • {{ $film->director }}</p>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                    @if($latestArticles->isNotEmpty())
                        <div class="space-y-2">
                            @foreach($latestArticles as $article)
                                <a href="{{ route('articles.show', $article->slug) }}" class="block bg-card border border-gray-800 hover:border-primary/50 rounded-xl p-4 transition-colors">
                                    <p class="text-sm font-semibold text-white">{{ $article->title }}</p>
                                    <p class="text-xs text-gray-400 mt-1">{{ $article->category }} • {{ $article->reading_time }} dk</p>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif
        @endif

        @foreach($groupMeta as $key => $meta)
            @php $group = $groups[$key] ?? ['total' => 0, 'items' => []]; @endphp
            @if($query !== '' && mb_strlen($query) >= 2 && ($type === 'all' ? $group['total'] > 0 : $key === (['film' => 'films', 'person' => 'people', 'article' => 'articles', 'interview' => 'interviews', 'collection' => 'collections'][$type] ?? $type)))
                <section class="space-y-3" aria-label="{{ $meta['label'] }}">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-bold text-white">{{ $meta['label'] }} <span class="text-gray-400 font-normal text-sm">({{ $group['total'] }})</span></h2>
                        @if($type === 'all' && $group['total'] > count($group['items']))
                            <a href="{{ route('search.index', ['q' => $query, 'type' => (['films' => 'film', 'people' => 'person', 'articles' => 'article', 'interviews' => 'interview', 'collections' => 'collection'][$key] ?? $key)]) }}" class="text-xs text-primary hover:underline">Tümünü gör →</a>
                        @endif
                    </div>

                    <div class="space-y-2">
                        @foreach($group['items'] as $item)
                            <a href="{{ $item['url'] }}" class="flex items-center gap-4 bg-card border border-gray-800 hover:border-primary/50 rounded-xl p-3 transition-colors">
                                @if(!empty($item['image']))
                                    <img src="{{ $item['image'] }}" alt="" class="w-12 h-16 object-cover rounded-lg bg-gray-900 shrink-0" loading="lazy" onerror="this.style.display='none'">
                                @else
                                    <span class="w-12 h-12 rounded-lg bg-gray-900 border border-gray-800 flex items-center justify-center text-lg shrink-0" aria-hidden="true">🎞️</span>
                                @endif
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-semibold text-white truncate">{{ $item['title'] }}</span>
                                    @if(!empty($item['subtitle']))
                                        <span class="block text-xs text-gray-400 truncate mt-0.5">{{ $item['subtitle'] }}</span>
                                    @endif
                                </span>
                                <span class="text-[10px] font-bold uppercase tracking-wider bg-primary/15 text-primary px-2 py-1 rounded shrink-0">{{ $meta['badge'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach
    </main>
</div>
@endsection
