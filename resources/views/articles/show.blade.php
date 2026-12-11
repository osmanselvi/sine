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

    <main class="py-10 max-w-4xl mx-auto px-4 space-y-8">
        @if(session('status'))
            <div class="bg-emerald-500/15 border border-emerald-500/40 text-emerald-300 px-4 py-3 rounded-xl text-sm font-medium">
                ✓ {{ session('status') }}
            </div>
        @endif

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

            @if($article->cover_image)
                <img
                    src="{{ $article->cover_image }}"
                    alt="{{ $article->title }} kapak görseli"
                    class="w-full h-64 md:h-96 object-cover rounded-xl border border-gray-800"
                    loading="eager"
                    decoding="async"
                    onerror="this.style.display='none'"
                >
            @endif

            @if($article->excerpt)
                <p class="text-lg text-gray-200 font-medium italic border-l-4 border-primary pl-4 leading-relaxed">
                    {{ $article->excerpt }}
                </p>
            @endif

            <div class="article-prose text-gray-200 leading-relaxed text-base">
                {!! $contentHtml !!}
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-6 border-t border-gray-800">
                @auth
                    <button
                        type="button"
                        onclick="toggleArticleLike('{{ $article->slug }}', this)"
                        aria-pressed="{{ $isLiked ? 'true' : 'false' }}"
                        data-liked="{{ $isLiked ? '1' : '0' }}"
                        class="btn btn-sm {{ $isLiked ? 'bg-danger/20 text-danger border border-danger/40' : 'btn-outline' }}"
                    >
                        ♥ <span class="likes-count">{{ $likesCount }}</span> Beğeni
                    </button>
                    <button
                        type="button"
                        onclick="toggleArticleBookmark('{{ $article->slug }}', this)"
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
                <span class="text-xs text-gray-400">Görüşleriniz editoryal tartışmaya katkı sağlar.</span>
            </div>

            <div class="space-y-4">
                @forelse($comments as $comment)
                    @include('partials.comment', ['comment' => $comment, 'targetType' => 'article', 'targetId' => $article->id])
                @empty
                    <p class="text-sm text-gray-400">Bu yazıya henüz yorum yapılmamış. İlk yorumu siz yazın.</p>
                @endforelse
            </div>

            @auth
                <form onsubmit="submitArticleComment(event, {{ $article->id }}, 0)" class="space-y-3 border-t border-gray-800 pt-5">
                    <label for="articleCommentContent" class="block text-sm font-semibold text-white">Yorumunuz</label>
                    <textarea id="articleCommentContent" rows="3" required maxlength="2000" class="w-full bg-gray-900 border border-gray-700 rounded-xl px-3 py-2 text-white text-sm" placeholder="Yazıya dair düşüncelerinizi paylaşın..."></textarea>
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

async function toggleArticleLike(slug, button) {
    if (button.dataset.busy === '1') return;
    button.dataset.busy = '1';
    try {
        const response = await fetch(`/api/articles/${encodeURIComponent(slug)}/like`, {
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

async function toggleArticleBookmark(slug, button) {
    if (button.dataset.busy === '1') return;
    button.dataset.busy = '1';
    try {
        const response = await fetch(`/api/articles/${encodeURIComponent(slug)}/bookmark`, {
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

async function submitArticleComment(event, articleId, parentId) {
    event.preventDefault();
    const form = event.target;
    const textarea = form.querySelector('textarea');
    const content = textarea ? textarea.value.trim() : '';
    if (!content) return;

    const response = await fetch('/api/comments', {
        method: 'POST',
        headers: interactionHeaders(),
        body: JSON.stringify({
            article_id: articleId,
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
