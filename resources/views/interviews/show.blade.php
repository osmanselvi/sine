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

            @php $videoEmbed = \App\Support\VideoEmbed::resolve($interview->video_url); @endphp
            @if($videoEmbed)
                <section class="space-y-3" aria-label="Video söyleşi">
                    <h2 class="text-base font-bold text-white">🎬 Video Söyleşi</h2>
                    <div class="aspect-video w-full rounded-xl overflow-hidden bg-black border border-gray-800">
                        <iframe
                            src="{{ $videoEmbed['embed_url'] }}"
                            title="{{ $interview->title }} videosu"
                            class="w-full h-full"
                            allow="autoplay; fullscreen; picture-in-picture; accelerometer; clipboard-write; encrypted-media; gyroscope"
                            allowfullscreen
                            referrerpolicy="strict-origin-when-cross-origin"
                            loading="lazy"
                        ></iframe>
                    </div>
                    <div class="flex items-center gap-3 flex-wrap">
                        <button
                            type="button"
                            onclick="openVideoLightbox('{{ $videoEmbed['embed_url'] }}', {{ Js::from($interview->title . ' — Video Söyleşi') }})"
                            class="btn btn-sm btn-primary text-xs"
                        >Sinema Modunda İzle</button>
                        <a href="{{ $videoEmbed['watch_url'] }}" target="_blank" rel="noopener noreferrer" class="text-xs text-gray-400 hover:text-primary">Videoyu {{ $videoEmbed['provider'] === 'vimeo' ? 'Vimeo' : 'YouTube' }} üzerinde aç ↗</a>
                    </div>
                </section>
            @elseif(filled($interview->video_url))
                <p class="text-sm text-gray-300 bg-gray-900/60 border border-gray-800 rounded-xl px-4 py-3">
                    Video: <a href="{{ $interview->video_url }}" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline break-all">Videoyu yeni sekmede aç ↗</a>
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

            <div class="flex flex-wrap items-center gap-3 pt-6 border-t border-gray-800">
                @auth
                    <button
                        type="button"
                        onclick="toggleInterviewLike('{{ $interview->slug }}', this)"
                        aria-pressed="{{ $isLiked ? 'true' : 'false' }}"
                        data-liked="{{ $isLiked ? '1' : '0' }}"
                        class="btn btn-sm {{ $isLiked ? 'bg-danger/20 text-danger border border-danger/40' : 'btn-outline' }}"
                    >
                        ♥ <span class="likes-count">{{ $likesCount }}</span> Beğeni
                    </button>
                    <button
                        type="button"
                        onclick="toggleInterviewBookmark('{{ $interview->slug }}', this)"
                        aria-pressed="{{ $isBookmarked ? 'true' : 'false' }}"
                        data-bookmarked="{{ $isBookmarked ? '1' : '0' }}"
                        class="btn btn-sm {{ $isBookmarked ? 'bg-secondary/20 text-secondary border border-secondary/40' : 'btn-outline' }}"
                    >
                        {{ $isBookmarked ? '🔖 Kaydedildi' : '🔖 Kaydet' }}
                    </button>
                @else
                    <button type="button" onclick="showLoginModal()" class="btn btn-sm btn-outline">♥ {{ $likesCount }} Beğeni</button>
                    <button type="button" onclick="showLoginModal()" class="btn btn-sm btn-outline">🔖 Kaydet</button>
                @endauth
                <a href="#comments" class="btn btn-sm btn-outline">💬 {{ $comments->count() }} Yorum</a>
            </div>
        </article>

        <section id="comments" class="bg-card border border-gray-800 rounded-2xl p-6 md:p-8 space-y-6">
            <div class="flex items-center justify-between gap-3 flex-wrap">
                <h2 class="text-lg font-bold text-white">💬 Okuyucu Yorumları ({{ $comments->count() }})</h2>
                <span class="text-xs text-gray-400">Söyleşiye dair görüşlerinizi paylaşın.</span>
            </div>

            <div class="space-y-4">
                @forelse($comments as $comment)
                    @include('partials.comment', ['comment' => $comment, 'targetType' => 'interview', 'targetId' => $interview->id])
                @empty
                    <p class="text-sm text-gray-400">Bu röportaja henüz yorum yapılmamış. İlk yorumu siz yazın.</p>
                @endforelse
            </div>

            @auth
                <form onsubmit="submitInterviewComment(event, {{ $interview->id }}, 0)" class="space-y-3 border-t border-gray-800 pt-5">
                    <label for="interviewCommentContent" class="block text-sm font-semibold text-white">Yorumunuz</label>
                    <textarea id="interviewCommentContent" rows="3" required maxlength="2000" class="w-full bg-gray-900 border border-gray-700 rounded-xl px-3 py-2 text-white text-sm" placeholder="Söyleşiye dair düşüncelerinizi paylaşın..."></textarea>
                    <button type="submit" class="btn btn-primary text-sm">Yorum Gönder</button>
                </form>
            @else
                <div class="border-t border-gray-800 pt-5">
                    <button type="button" onclick="showLoginModal()" class="btn btn-primary text-sm">Yorum yapmak için giriş yapın</button>
                </div>
            @endauth
        </section>
    </main>
</div>

@push('scripts')
<script>
function interactionHeaders() {
    const headers = {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
    };
    const token = localStorage.getItem('authToken');
    if (token) {
        headers['Authorization'] = `Bearer ${token}`;
    }
    return headers;
}

async function toggleInterviewLike(slug, button) {
    if (button.dataset.busy === '1') return;
    button.dataset.busy = '1';
    try {
        const response = await fetch(`/api/interviews/${encodeURIComponent(slug)}/like`, {
            method: 'POST',
            headers: interactionHeaders(),
        });
        if (response.status === 401) {
            showLoginModal();
            return;
        }
        const data = await response.json();
        if (response.ok && data.success) {
            button.dataset.liked = data.liked ? '1' : '0';
            button.setAttribute('aria-pressed', data.liked ? 'true' : 'false');
            const count = button.querySelector('.likes-count');
            if (count) count.textContent = data.likes_count;
        }
    } finally {
        button.dataset.busy = '0';
    }
}

async function toggleInterviewBookmark(slug, button) {
    if (button.dataset.busy === '1') return;
    button.dataset.busy = '1';
    try {
        const response = await fetch(`/api/interviews/${encodeURIComponent(slug)}/bookmark`, {
            method: 'POST',
            headers: interactionHeaders(),
        });
        if (response.status === 401) {
            showLoginModal();
            return;
        }
        const data = await response.json();
        if (response.ok && data.success) {
            button.dataset.bookmarked = data.bookmarked ? '1' : '0';
            button.setAttribute('aria-pressed', data.bookmarked ? 'true' : 'false');
            button.textContent = data.bookmarked ? '🔖 Kaydedildi' : '🔖 Kaydet';
        }
    } finally {
        button.dataset.busy = '0';
    }
}

async function submitInterviewComment(event, interviewId, parentId) {
    event.preventDefault();
    const form = event.target;
    const textarea = form.querySelector('textarea');
    const content = textarea ? textarea.value.trim() : '';
    if (!content) return;

    const response = await fetch('/api/comments', {
        method: 'POST',
        headers: interactionHeaders(),
        body: JSON.stringify({
            interview_id: interviewId,
            parent_id: parentId,
            content,
        }),
    });

    if (response.status === 401) {
        showLoginModal();
        return;
    }

    if (response.ok) {
        window.location.reload();
        return;
    }

    const data = await response.json().catch(() => ({}));
    alert(data.message || 'Yorum gönderilemedi.');
}
</script>
@endpush
@endsection
