<a href="{{ route('films.show', $film->slug) }}"
   class="my-6 flex flex-col sm:flex-row gap-4 bg-gray-900/80 border border-primary/40 hover:border-primary rounded-xl overflow-hidden transition-colors no-underline not-prose">
    <div class="sm:w-32 shrink-0 bg-gray-950">
        <img
            src="{{ $film->poster_url ?: 'https://placehold.co/300x450/1e293b/f1f5f9?text=' . urlencode($film->title) }}"
            alt="{{ $film->title }} afişi"
            class="w-full h-40 sm:h-full object-cover"
            loading="lazy"
            decoding="async"
        >
    </div>
    <div class="p-4 space-y-1.5 min-w-0">
        <span class="inline-block text-[10px] font-bold uppercase tracking-wider text-primary bg-primary/15 px-2 py-0.5 rounded">
            🎬 Film Kartı
        </span>
        <h3 class="text-lg font-bold text-white leading-tight">{{ $film->title }} <span class="text-gray-400 font-normal">({{ $film->year }})</span></h3>
        @if($film->director)
            <p class="text-xs text-gray-300">Yönetmen: <span class="text-white font-medium">{{ $film->director }}</span></p>
        @endif
        @if($film->genre)
            <p class="text-xs text-gray-400">{{ $film->genre }} @if($film->runtime) • {{ $film->runtime }} dk @endif</p>
        @endif
        <span class="inline-flex items-center gap-1 text-xs text-secondary font-semibold pt-1">Film sayfasına git →</span>
    </div>
</a>
