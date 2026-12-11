@extends('layouts.app')

@section('title', $festivalName . ' Arşivi | Cinema Culture')
@section('meta_description', $festivalName . ' festivalinde ödül alan filmler ve yıllara göre ödül listesi.')

@section('content')
@php
    $resultLabels = [
        'winner' => ['label' => '🏆 Kazanan', 'class' => 'bg-secondary/20 text-secondary border-secondary/40'],
        'nominee' => ['label' => 'Aday', 'class' => 'bg-primary/20 text-primary border-primary/40'],
        'official_selection' => ['label' => 'Resmî Seçki', 'class' => 'bg-gray-800 text-gray-300 border-gray-700'],
    ];
@endphp
<div class="min-h-screen bg-background text-text">
    <main class="py-8 max-w-6xl mx-auto px-4 space-y-8">
        <nav class="text-xs text-gray-400" aria-label="Sayfa yolu">
            <a href="{{ route('home') }}" class="hover:text-primary">Ana Sayfa</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('festivals.index') }}" class="hover:text-primary">Festival Arşivi</a>
            <span aria-hidden="true">/</span>
            <span class="text-gray-200">{{ $festivalName }}</span>
        </nav>

        <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-2">
            <h1 class="text-2xl font-bold text-white">🏆 {{ $festivalName }}</h1>
            <p class="text-sm text-gray-400">{{ $totalAwards }} ödül kaydı • {{ $filmsCount }} film</p>
        </section>

        @foreach($groupedAwards as $year => $yearAwards)
            <section class="space-y-3" aria-label="{{ $year }} ödülleri">
                <h2 class="text-lg font-bold text-white border-b border-gray-800 pb-2">{{ $year }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach($yearAwards as $award)
                        @php $result = $resultLabels[$award->result] ?? ['label' => $award->result, 'class' => 'bg-gray-800 text-gray-300 border-gray-700']; @endphp
                        <article class="bg-card border border-gray-800 rounded-xl p-4 flex gap-4">
                            @if($award->film?->poster_url)
                                <a href="{{ route('films.show', $award->film->slug) }}" class="shrink-0">
                                    <img src="{{ $award->film->poster_url }}" alt="{{ $award->film->title }} afişi" class="w-16 h-24 object-cover rounded-lg bg-gray-900" loading="lazy">
                                </a>
                            @endif
                            <div class="min-w-0 space-y-1.5">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-[10px] font-bold border px-2 py-0.5 rounded-full {{ $result['class'] }}">{{ $result['label'] }}</span>
                                    <span class="text-[11px] text-gray-400">{{ $award->year }}</span>
                                </div>
                                <a href="{{ route('films.show', $award->film->slug) }}" class="block font-semibold text-white hover:text-primary leading-snug">
                                    {{ $award->film?->title }}
                                    @if($award->film?->year)<span class="text-gray-400 font-normal">({{ $award->film->year }})</span>@endif
                                </a>
                                <p class="text-xs text-gray-300">{{ $award->award_name }}</p>
                                @if($award->person)
                                    <p class="text-xs text-gray-400">
                                        Kişi:
                                        <a href="{{ route('people.show', $award->person->slug) }}" class="text-secondary hover:underline">{{ $award->person->name }}</a>
                                    </p>
                                @endif
                                <a href="{{ route('festivals.show', urlencode($festivalName)) }}" class="sr-only">{{ $festivalName }}</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach

        <a href="{{ route('festivals.index') }}" class="inline-flex btn btn-outline text-sm">← Tüm festivaller</a>
    </main>
</div>
@endsection
