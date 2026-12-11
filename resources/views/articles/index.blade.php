@extends('layouts.app')

@section('title', 'Sinema Yazıları & Kuramsal Dosyalar | Cinema Culture')

@section('content')
<div class="min-h-screen bg-background text-text">

    <header class="border-b border-gray-700 bg-card/50 backdrop-blur py-4 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 flex items-center justify-between gap-4 flex-wrap">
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
                <span class="text-sm font-semibold text-primary">Sinema Yazıları</span>
            </div>

            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline">Dashboard (+ Yazı Ekle)</a>
                @endauth
                <a href="{{ route('home') }}" class="btn btn-sm btn-primary">← Ana Sayfa</a>
            </div>
        </div>
    </header>

    <main class="py-8 max-w-7xl mx-auto px-4 space-y-8">
        <section class="bg-card border border-gray-800 rounded-2xl p-6 md:p-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-2">
                <span class="text-xs font-semibold uppercase tracking-wider bg-primary/20 text-primary px-3 py-1 rounded-full">
                    Sinema Kültürü & Eleştirel Düşünce
                </span>
                <h1 class="text-2xl sm:text-4xl font-bold text-white">Sinema Yazıları & Dosyalar</h1>
                <p class="text-gray-300 text-sm max-w-2xl">
                    Yönetmen sineması, estetik kuramlar, film çözümlemeleri ve dünya festivallerinden derinlikli inceleme yazıları.
                </p>
            </div>
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-primary text-sm shrink-0">✒️ Yeni Sinema Yazısı Yaz</a>
            @endauth
        </section>

        <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($articles as $article)
                <article class="bg-card border border-gray-800 hover:border-primary/50 rounded-2xl p-6 flex flex-col justify-between gap-4 transition-all hover:-translate-y-1">
                    <div class="space-y-3">
                        @if($article->cover_image)
                            <img
                                src="{{ $article->cover_image }}"
                                alt="{{ $article->title }} kapak görseli"
                                class="w-full h-36 object-cover rounded-xl border border-gray-800"
                                loading="lazy"
                                decoding="async"
                                onerror="this.style.display='none'"
                            >
                        @endif
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="bg-primary/20 text-primary font-semibold px-2.5 py-0.5 rounded-full">{{ $article->category }}</span>
                            <span class="text-gray-400">{{ $article->reading_time }} dk okuma</span>
                        </div>
                        <a href="{{ route('articles.show', $article->slug) }}" class="block group">
                            <h2 class="text-lg font-bold text-white group-hover:text-primary transition-colors line-clamp-2">{{ $article->title }}</h2>
                        </a>
                        @if($article->film)
                            <a href="{{ route('films.show', $article->film->slug) }}" class="inline-block text-xs text-secondary hover:underline">
                                🎬 İlgili Film: {{ $article->film->title }} ({{ $article->film->year }})
                            </a>
                        @endif
                        <p class="text-gray-300 text-sm line-clamp-3 leading-relaxed">{{ $article->excerpt }}</p>
                    </div>

                    <div class="pt-4 border-t border-gray-800 flex items-center justify-between text-xs text-gray-400">
                        <span>✒️ {{ $article->author?->name ?? 'Editör' }}</span>
                        <a href="{{ route('articles.show', $article->slug) }}" class="text-primary font-medium hover:underline">Yazıyı Oku →</a>
                    </div>
                </article>
            @empty
                <div class="col-span-full bg-card border border-gray-800 rounded-2xl p-8 text-center text-gray-400">
                    Henüz yayınlanmış sinema yazısı bulunmuyor.
                </div>
            @endforelse
        </section>
    </main>
</div>
@endsection
