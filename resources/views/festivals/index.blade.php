@extends('layouts.app')

@section('title', 'Festival Arşivi | Cinema Culture')
@section('meta_description', 'Cannes, Oscar ve diğer festivallerin film ödül arşivi.')

@section('content')
<div class="min-h-screen bg-background text-text">
    <main class="py-8 max-w-6xl mx-auto px-4 space-y-8">
        <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-2">
            <h1 class="text-2xl font-bold text-white">🏆 Festival Arşivi</h1>
            <p class="text-sm text-gray-400">
                Platformdaki filmlerin festival ve ödül kayıtları. Bir festivale tıklayarak yıllara göre tüm ödülleri görün.
            </p>
        </section>

        @if($festivals->isEmpty())
            <p class="text-sm text-gray-400">Henüz festival kaydı bulunmuyor.</p>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($festivals as $festival)
                    <a
                        href="{{ route('festivals.show', urlencode($festival->festival_name)) }}"
                        class="bg-card border border-gray-800 hover:border-secondary/60 rounded-2xl p-5 space-y-3 transition-colors"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <h2 class="text-lg font-bold text-white leading-tight">{{ $festival->festival_name }}</h2>
                            <span class="text-[11px] font-bold bg-secondary/20 text-secondary border border-secondary/40 px-2 py-1 rounded-full shrink-0">
                                🏆 {{ $festival->awards_count }} ödül
                            </span>
                        </div>
                        <div class="text-xs text-gray-300 space-y-1">
                            <p>{{ $festival->films_count }} film • {{ $festival->year_from }}–{{ $festival->year_to }}</p>
                            <p>
                                @if($festival->winners_count > 0)Kazanan: {{ $festival->winners_count }} @endif
                                @if($festival->nominees_count > 0)• Aday: {{ $festival->nominees_count }} @endif
                                @if($festival->selections_count > 0)• Resmî Seçki: {{ $festival->selections_count }} @endif
                            </p>
                        </div>
                        <span class="inline-flex text-xs text-secondary font-semibold">Arşivi gör →</span>
                    </a>
                @endforeach
            </div>
        @endif
    </main>
</div>
@endsection
