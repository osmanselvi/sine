@extends('layouts.app')

@section('title', $interview->title . ' - Röportaj | Cinema Culture')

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
                @if($interview->film)
                    <a href="{{ route('films.show', $interview->film->slug) }}" class="text-sm text-gray-300 hover:text-primary">
                        ← {{ $interview->film->title }} Filmine Dön
                    </a>
                @endif
            </div>
            <a href="{{ route('home') }}" class="btn btn-sm btn-primary">Ana Sayfa</a>
        </div>
    </header>

    <main class="py-10 max-w-4xl mx-auto px-4 space-y-8">
        <article class="bg-card border border-gray-800 rounded-2xl p-6 md:p-10 space-y-6 shadow-xl">
            <div class="space-y-3 border-b border-gray-800 pb-6">
                <div class="flex items-center gap-2 flex-wrap text-xs">
                    <span class="bg-secondary/20 text-secondary font-semibold uppercase tracking-wider px-3 py-1 rounded-full">
                        🎙️ {{ ucfirst($interview->interviewee_role) }} Röportajı
                    </span>
                    @if($interview->person)
                        <a href="{{ route('people.show', $interview->person->slug) }}" class="bg-primary/20 text-primary hover:bg-primary/30 px-3 py-1 rounded-full font-medium">
                            {{ $interview->interviewee_name }} Filmografisi →
                        </a>
                    @else
                        <span class="text-gray-300 font-semibold">{{ $interview->interviewee_name }}</span>
                    @endif
                </div>

                <h1 class="text-2xl sm:text-4xl font-bold text-white leading-tight">{{ $interview->title }}</h1>

                <div class="flex items-center justify-between gap-4 flex-wrap pt-2">
                    @if($interview->author)
                        <div class="text-xs text-gray-400">
                            Söyleşi: <a href="{{ route('users.show', $interview->author) }}" class="text-white font-semibold hover:text-primary underline decoration-gray-700">{{ $interview->author->name }}</a>
                        </div>
                    @endif
                    @if($interview->film)
                        <a href="{{ route('films.show', $interview->film->slug) }}" class="inline-flex items-center gap-2 text-sm text-primary hover:underline font-medium">
                            🎬 İlgili Film: {{ $interview->film->title }} ({{ $interview->film->year }})
                        </a>
                    @endif
                </div>
            </div>

            @if($interview->excerpt)
                <p class="text-lg text-gray-200 font-medium italic border-l-4 border-secondary pl-4 leading-relaxed">
                    {{ $interview->excerpt }}
                </p>
            @endif

            <!-- Structured Editorial Q&A Blocks -->
            <div class="space-y-5">
                @foreach($interview->formattedBlocks() as $block)
                    @if($block['type'] === 'question')
                        <div class="bg-gray-900/90 border-l-4 border-primary rounded-r-xl p-4 space-y-1">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-primary block">
                                🎙️ Soru ({{ $block['speaker'] }})
                            </span>
                            <p class="text-base font-semibold text-white leading-relaxed">
                                {{ $block['text'] }}
                            </p>
                        </div>
                    @elseif($block['type'] === 'answer')
                        <div class="bg-gray-800/40 border border-gray-800 rounded-xl p-5 space-y-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-secondary block">
                                💬 {{ $block['speaker'] }}
                            </span>
                            <p class="text-gray-200 leading-relaxed text-base">
                                {{ $block['text'] }}
                            </p>
                        </div>
                    @else
                        <p class="text-gray-200 leading-relaxed text-base">
                            {{ $block['text'] }}
                        </p>
                    @endif
                @endforeach
            </div>
        </article>
    </main>
</div>
@endsection
