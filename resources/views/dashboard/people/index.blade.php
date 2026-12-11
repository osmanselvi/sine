@extends('layouts.app')

@section('title', 'Kişileri Düzenle | Cinema Culture')

@section('content')
<div class="min-h-screen bg-background text-text">
    <header class="border-b border-gray-700 bg-card/50 backdrop-blur py-4 sticky top-0 z-30">
        <div class="max-w-6xl mx-auto px-4 flex items-center justify-between gap-4">
            <a href="{{ route('dashboard') }}" class="text-sm text-gray-300 hover:text-primary">← Dashboard'a Dön</a>
            <span class="text-sm font-semibold text-primary">Kişiler ({{ $people->total() }})</span>
        </div>
    </header>

    <main class="py-8 max-w-6xl mx-auto px-4 space-y-6">
        @if(session('status'))
            <div class="bg-success/15 border border-success/40 text-success px-4 py-3 rounded-xl text-sm font-medium">
                ✓ {{ session('status') }}
            </div>
        @endif

        <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
            <div class="flex items-center justify-between gap-4 flex-wrap">
                <div>
                    <h1 class="text-2xl font-bold text-white">👤 Kişi Profilleri</h1>
                    <p class="text-sm text-gray-400 mt-1">Yönetmen, oyuncu ve ekip üyelerinin biyografi, fotoğraf, doğum tarihi ve ülke bilgilerini düzenleyin.</p>
                </div>
            </div>

            <form method="GET" action="{{ route('dashboard.people.index') }}" class="flex items-center gap-2 max-w-md">
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="İsim ara..."
                    aria-label="Kişi ara"
                    class="flex-1 bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-primary"
                >
                <button type="submit" class="btn btn-primary text-sm">Ara</button>
            </form>
        </section>

        <section class="bg-card border border-gray-800 rounded-2xl overflow-hidden">
            @forelse($people as $person)
                <div class="flex items-center justify-between gap-4 px-5 py-3.5 border-b border-gray-800/70 last:border-0 hover:bg-gray-800/40 transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        @if($person->photo_url)
                            <img src="{{ $person->photo_url }}" alt="{{ $person->name }} fotoğrafı" class="w-10 h-10 rounded-full object-cover bg-gray-900 shrink-0" loading="lazy" onerror="this.style.display='none'">
                        @else
                            <span class="w-10 h-10 rounded-full bg-primary/20 text-primary flex items-center justify-center font-bold shrink-0" aria-hidden="true">{{ strtoupper(mb_substr($person->name, 0, 1)) }}</span>
                        @endif
                        <div class="min-w-0">
                            <a href="{{ route('people.show', $person->slug) }}" class="block text-sm font-semibold text-white hover:text-primary truncate">{{ $person->name }}</a>
                            <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                @if(blank($person->bio))<span class="text-[10px] font-semibold bg-danger/20 text-danger border border-danger/40 px-1.5 py-0.5 rounded">Bio yok</span>@endif
                                @if(blank($person->photo_url))<span class="text-[10px] font-semibold bg-danger/20 text-danger border border-danger/40 px-1.5 py-0.5 rounded">Fotoğraf yok</span>@endif
                                @if(blank($person->birth_date))<span class="text-[10px] font-semibold bg-secondary/20 text-secondary border border-secondary/40 px-1.5 py-0.5 rounded">Doğum tarihi yok</span>@endif
                                @if(blank($person->country))<span class="text-[10px] font-semibold bg-secondary/20 text-secondary border border-secondary/40 px-1.5 py-0.5 rounded">Ülke yok</span>@endif
                                @if(filled($person->bio) && filled($person->photo_url))<span class="text-[10px] font-semibold bg-success/20 text-success border border-success/40 px-1.5 py-0.5 rounded">Eksiksiz</span>@endif
                            </div>
                        </div>
                    </div>
                    <a href="{{ route('dashboard.people.edit', $person) }}" class="btn btn-sm btn-outline text-xs shrink-0">✎ Düzenle</a>
                </div>
            @empty
                <p class="px-5 py-12 text-center text-sm text-gray-400">
                    @if($search !== '')
                        “{{ $search }}” için kişi bulunamadı.
                    @else
                        Kayıtlı kişi bulunmuyor.
                    @endif
                </p>
            @endforelse
        </section>

        @if($people->hasPages())
            <div>{{ $people->links() }}</div>
        @endif
    </main>
</div>
@endsection
