@extends('layouts.app')

@section('title', $collection->title . ' - Kürasyon Seçkisi | Cinema Culture')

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
                <span class="text-sm text-gray-300">Kürasyon Seçkisi</span>
            </div>
            <a href="{{ route('home') }}" class="btn btn-sm btn-primary">← Ana Sayfa</a>
        </div>
    </header>

    <main class="py-8 max-w-7xl mx-auto px-4 space-y-8">
        <section class="bg-card border border-gray-800 rounded-2xl p-6 md:p-8 space-y-3">
            <div class="flex items-center gap-2">
                @if($collection->is_editorial)
                    <span class="text-xs font-semibold uppercase tracking-wider bg-secondary/20 text-secondary px-3 py-1 rounded-full">Editoryal Seçki</span>
                @endif
                <span class="text-xs text-gray-400">{{ $collection->films->count() }} Film</span>
            </div>
            <h1 class="text-2xl sm:text-4xl font-bold text-white">{{ $collection->title }}</h1>
            @if($collection->description)
                <p class="text-gray-300 text-base leading-relaxed max-w-3xl">{{ $collection->description }}</p>
            @endif
        </section>

        <section class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-6">
            @foreach($collection->films as $film)
                <a
                    href="{{ route('films.show', $film->slug) }}"
                    class="group bg-card border border-gray-800 hover:border-primary/50 rounded-xl overflow-hidden hover:-translate-y-1 transition-all duration-200 flex flex-col"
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
                    <div class="p-4 flex-1 flex flex-col justify-between space-y-2">
                        <div>
                            <h3 class="font-semibold text-sm text-white group-hover:text-primary transition-colors">{{ $film->title }}</h3>
                            <p class="text-xs text-gray-400 mt-1">{{ $film->director }}</p>
                        </div>
                        @if($film->pivot?->curator_note)
                            <p class="text-xs text-gray-300 italic border-l-2 border-primary pl-2 line-clamp-3">
                                "{{ $film->pivot->curator_note }}"
                            </p>
                        @endif
                    </div>
                </a>
            @endforeach
        </section>
    </main>
</div>
@endsection
