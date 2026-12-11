@extends('layouts.app')

@section('title', 'Kaydedilenlerim | Cinema Culture')

@section('content')
<div class="min-h-screen bg-background text-text">
    <header class="border-b border-gray-700 bg-card/50 backdrop-blur py-4 sticky top-0 z-30">
        <div class="max-w-5xl mx-auto px-4 flex items-center justify-between gap-4 flex-wrap">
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
                <span class="text-sm font-semibold text-primary">Kaydedilenlerim</span>
            </div>
            <a href="{{ route('profile.show') }}" class="btn btn-sm btn-outline">← Arşivime Dön</a>
        </div>
    </header>

    <main class="py-8 max-w-5xl mx-auto px-4 space-y-8">
        <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-2">
            <h1 class="text-2xl font-bold text-white">🔖 Kaydedilenlerim</h1>
            <p class="text-sm text-gray-400">
                Okumak için kaydettiğiniz sinema yazıları ve röportajlar yalnızca size görünür.
            </p>
        </section>

        <section class="space-y-4">
            <h2 class="text-lg font-bold text-white">Sinema Yazıları ({{ $articles->count() }})</h2>
            @forelse($articles as $article)
                <article class="bg-card border border-gray-800 hover:border-primary/50 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition-colors">
                    <div class="space-y-1 min-w-0">
                        <a href="{{ route('articles.show', $article->slug) }}" class="font-semibold text-white hover:text-primary">{{ $article->title }}</a>
                        <div class="text-xs text-gray-400">
                            {{ $article->category }} • {{ $article->author?->name ?? 'Sinema Editörü' }}
                            @if($article->film) • 🎬 {{ $article->film->title }} ({{ $article->film->year }}) @endif
                        </div>
                    </div>
                    <form method="POST" action="{{ route('articles.bookmark', $article->slug) }}" class="shrink-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline text-xs">Kaydı Kaldır</button>
                    </form>
                </article>
            @empty
                <p class="text-sm text-gray-400">Henüz kaydettiğiniz bir sinema yazısı yok.</p>
            @endforelse
        </section>

        <section class="space-y-4">
            <h2 class="text-lg font-bold text-white">Röportajlar ({{ $interviews->count() }})</h2>
            @forelse($interviews as $interview)
                <article class="bg-card border border-gray-800 hover:border-secondary/50 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition-colors">
                    <div class="space-y-1 min-w-0">
                        <a href="{{ route('interviews.show', $interview->slug) }}" class="font-semibold text-white hover:text-secondary">{{ $interview->title }}</a>
                        <div class="text-xs text-gray-400">
                            {{ $interview->interviewee_name }} ({{ $interview->interviewee_role }})
                            @if($interview->film) • 🎬 {{ $interview->film->title }} ({{ $interview->film->year }}) @endif
                        </div>
                    </div>
                    <form method="POST" action="{{ route('interviews.bookmark', $interview->slug) }}" class="shrink-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline text-xs">Kaydı Kaldır</button>
                    </form>
                </article>
            @empty
                <p class="text-sm text-gray-400">Henüz kaydettiğiniz bir röportaj yok.</p>
            @endforelse
        </section>
    </main>
</div>
@endsection
