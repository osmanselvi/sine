@extends('layouts.app')

@section('title', 'Akışım | Cinema Culture')

@section('content')
<div class="min-h-screen bg-background text-text">
    <main class="py-8 max-w-4xl mx-auto px-4 space-y-6">
        <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-2">
            <h1 class="text-2xl font-bold text-white">📰 Akışım</h1>
            <p class="text-sm text-gray-400">
                Takip ettiğiniz {{ $followingCount }} kullanıcının son içerikleri.
            </p>
            <nav class="flex items-center gap-2 flex-wrap pt-2 text-xs" aria-label="Akış sekmeleri">
                @foreach(['all' => 'Tümü', 'reviews' => 'Eleştiriler', 'articles' => 'Yazılar', 'interviews' => 'Röportajlar', 'collections' => 'Seçkiler'] as $value => $label)
                    <a
                        href="{{ route('feed', ['tab' => $value]) }}"
                        aria-current="{{ $tab === $value ? 'page' : 'false' }}"
                        class="px-3 py-1.5 rounded-lg font-medium transition-colors {{ $tab === $value ? 'bg-primary text-white' : 'bg-gray-900 text-gray-300 border border-gray-700 hover:border-primary/50' }}"
                    >{{ $label }}</a>
                @endforeach
            </nav>
        </section>

        @if($isEmptyFeed)
            <section class="bg-card border border-gray-800 rounded-2xl p-8 text-center space-y-3">
                <p class="text-3xl" aria-hidden="true">👥</p>
                <h2 class="text-lg font-semibold text-white">Henüz kimseyi takip etmiyorsun.</h2>
                <p class="text-sm text-gray-400">Akışının dolması için birkaç üyeyi takip et. Takiplerinin eleştirileri, yazıları ve söyleşileri burada görünecek.</p>
            </section>

            @if($suggestedUsers->isNotEmpty())
                <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4" aria-label="Önerilen üyeler">
                    <h3 class="text-base font-bold text-white">Önerilen Üyeler</h3>
                    <div class="space-y-2">
                        @foreach($suggestedUsers as $member)
                            <div class="flex items-center justify-between gap-3 bg-gray-900/60 border border-gray-800 rounded-xl px-4 py-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-9 h-9 rounded-full bg-primary/20 text-primary flex items-center justify-center font-bold text-sm shrink-0" aria-hidden="true">
                                        {{ strtoupper(mb_substr($member->name, 0, 1)) }}
                                    </span>
                                    <span class="min-w-0">
                                        <a href="{{ route('users.show', $member) }}" class="block text-sm font-semibold text-white hover:text-primary truncate">{{ $member->name }}</a>
                                        <span class="block text-[11px] text-gray-400">{{ $member->role?->label() ?? '' }} • {{ $member->followers_count }} takipçi</span>
                                    </span>
                                </div>
                                <form method="POST" action="{{ route('users.follow', $member) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-primary text-xs">Takip Et</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        @else
            <section class="space-y-3" aria-label="Akış içerikleri">
                @forelse($items as $item)
                    @php
                        $typeMeta = [
                            'review' => ['label' => '🎬 Eleştiri', 'class' => 'bg-secondary/20 text-secondary border-secondary/40'],
                            'article' => ['label' => '✍ Yazı', 'class' => 'bg-primary/20 text-primary border-primary/40'],
                            'interview' => ['label' => '🎙️ Röportaj', 'class' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40'],
                            'collection' => ['label' => '🗂️ Seçki', 'class' => 'bg-purple-500/20 text-purple-300 border-purple-500/40'],
                        ][$item['type']] ?? ['label' => 'İçerik', 'class' => 'bg-gray-800 text-gray-300 border-gray-700'];
                        $initial = strtoupper(mb_substr($item['authorName'] ?? 'K', 0, 1));
                    @endphp
                    <article class="bg-card border border-gray-800 hover:border-primary/40 rounded-xl p-4 transition-colors">
                        <div class="flex items-start gap-3">
                            <span class="w-10 h-10 rounded-full bg-primary/20 text-primary flex items-center justify-center font-bold shrink-0" aria-hidden="true">{{ $initial }}</span>
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex items-center gap-2 flex-wrap text-xs">
                                    <span class="font-semibold text-white">{{ $item['authorName'] }}</span>
                                    <span class="text-[10px] font-bold border px-2 py-0.5 rounded-full {{ $typeMeta['class'] }}">{{ $typeMeta['label'] }}</span>
                                    <span class="text-gray-400">{{ $item['created_at']?->diffForHumans() }}</span>
                                </div>
                                <a href="{{ $item['url'] }}" class="block font-semibold text-white hover:text-primary leading-snug">{{ $item['title'] }}</a>
                                @if(!empty($item['meta']))
                                    <p class="text-xs text-gray-400">{{ $item['meta'] }}</p>
                                @endif
                                @if(!empty($item['excerpt']))
                                    <p class="text-sm text-gray-300 leading-relaxed">{{ $item['excerpt'] }}</p>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="bg-card border border-gray-800 rounded-2xl p-10 text-center space-y-2">
                        <p class="text-sm text-gray-300 font-medium">Bu sekmede gösterilecek içerik yok.</p>
                        <p class="text-xs text-gray-400">Takip ettiğiniz kullanıcılar yakında içerik paylaştığında burada göreceksiniz.</p>
                    </div>
                @endforelse
            </section>

            @if($paginator && $paginator->hasPages())
                <div>{{ $paginator->links() }}</div>
            @endif
        @endif
    </main>
</div>
@endsection
