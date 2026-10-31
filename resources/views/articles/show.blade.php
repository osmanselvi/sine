@extends('layouts.app')

@section('title', $article->title . ' - Sinema Yazısı | Cinema Culture')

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
                <a href="{{ route('articles.index') }}" class="text-sm text-gray-300 hover:text-primary">← Tüm Sinema Yazıları</a>
            </div>
            <a href="{{ route('home') }}" class="btn btn-sm btn-primary">Ana Sayfa</a>
        </div>
    </header>

    <main class="py-10 max-w-4xl mx-auto px-4 space-y-10">
        <article class="bg-card border border-gray-800 rounded-2xl p-6 md:p-10 space-y-6 shadow-xl">
            <div class="space-y-3 border-b border-gray-800 pb-6">
                <div class="flex items-center gap-3 flex-wrap text-xs">
                    <span class="bg-primary/20 text-primary font-semibold px-3 py-1 rounded-full">{{ $article->category }}</span>
                    <span class="text-gray-400">• {{ $article->reading_time }} dk okuma süresi</span>
                    @if($article->published_at)
                        <span class="text-gray-400">• {{ $article->published_at->format('d.m.Y') }}</span>
                    @endif
                </div>

                <h1 class="text-2xl sm:text-4xl font-bold text-white leading-tight">{{ $article->title }}</h1>

                <div class="flex items-center justify-between gap-4 flex-wrap pt-2">
                    <div class="text-sm text-gray-300">
                        Yazar:
                        @if($article->author)
                            <a href="{{ route('users.show', $article->author) }}" class="font-bold text-white hover:text-primary underline decoration-gray-700">{{ $article->author->name }}</a>
                        @else
                            <strong class="text-white">Sinema Editörü</strong>
                        @endif
                    </div>
                    @if($article->film)
                        <a href="{{ route('films.show', $article->film->slug) }}" class="text-xs bg-secondary/20 text-secondary hover:bg-secondary/30 px-3 py-1.5 rounded-lg font-medium transition-colors">
                            🎬 İncelenen Film: {{ $article->film->title }} ({{ $article->film->year }}) →
                        </a>
                    @endif
                </div>
            </div>

            @if($article->excerpt)
                <p class="text-lg text-gray-200 font-medium italic border-l-4 border-primary pl-4 leading-relaxed">
                    {{ $article->excerpt }}
                </p>
            @endif

            @php
                $paragraphs = preg_split('/\R{2,}/', trim((string) $article->content)) ?: [];
            @endphp
            <div class="text-gray-200 leading-relaxed space-y-5 text-base">
                @foreach($paragraphs as $idx => $para)
                    <p class="{{ $idx === 0 ? 'text-lg text-white font-normal leading-relaxed' : 'text-gray-200 leading-relaxed' }}">
                        {{ trim($para) }}
                    </p>
                @endforeach
            </div>
        </article>
    </main>
</div>
@endsection
