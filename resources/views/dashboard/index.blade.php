@extends('layouts.app')

@section('title', 'Yönetim & Üretim Paneli (Dashboard) | Cinema Culture')

@section('content')
<div class="min-h-screen bg-background text-text">

    <!-- Header -->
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
                <span class="text-sm font-semibold text-primary">Dashboard ({{ $user->role->label() }})</span>
            </div>

            <div class="flex items-center gap-3">
                @if($user->canApproveContent())
                    <a href="{{ route('dashboard.people.index') }}" class="btn btn-sm btn-outline">👤 Kişiler</a>
                @endif
                <a href="{{ route('articles.index') }}" class="btn btn-sm btn-outline">Sinema Yazıları</a>
                <a href="{{ route('profile.show') }}" class="btn btn-sm btn-outline">Arşivim</a>
                <a href="{{ route('home') }}" class="btn btn-sm btn-primary">← Ana Sayfa</a>
            </div>
        </div>
    </header>

    <main class="py-8 max-w-7xl mx-auto px-4 space-y-10">

        @if(session('status'))
            <div class="bg-success/15 border border-success/40 text-success px-4 py-3 rounded-xl text-sm font-medium">
                ✓ {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-danger/15 border border-danger/40 text-danger px-4 py-3 rounded-xl text-sm space-y-1">
                @foreach($errors->all() as $error)
                    <div>• {{ $error }}</div>
                @endforeach
            </div>
        @endif

        <!-- Active User Role & Role Matrix Overview -->
        <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-gray-800 pb-5">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider bg-primary/20 text-primary px-3 py-1 rounded-full">
                            Aktif Rolünüz: {{ $user->role->value }}
                        </span>
                        <span class="text-sm text-gray-300 font-medium">{{ $user->role->label() }}</span>
                    </div>
                    <h1 class="text-2xl font-bold text-white">Hoş geldiniz, {{ $user->name }}</h1>
                    <p class="text-sm text-gray-400">{{ $user->role->description() }}</p>
                </div>
            </div>

            <!-- Role Responsibilities Guide -->
            <div>
                <h2 class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-3">Platform Rol ve Görev Dağılımı</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
                    @foreach($roles as $roleCase)
                        <div class="p-3.5 rounded-xl border {{ $user->role === $roleCase ? 'bg-primary/10 border-primary' : 'bg-gray-900/60 border-gray-800' }}">
                            <div class="font-bold text-white mb-1 flex items-center justify-between">
                                <span>{{ strtoupper($roleCase->value) }}</span>
                                @if($user->role === $roleCase)
                                    <span class="text-[10px] bg-primary text-white px-1.5 py-0.5 rounded">Siz</span>
                                @endif
                            </div>
                            <p class="text-gray-400 leading-relaxed">{{ $roleCase->description() }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- 1. MODERATION QUEUE (Admin & WebAdmin) -->
        @if($user->canApproveContent())
            <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-white">Onay Bekleyen İçerikler Merkezi (WebAdmin & Admin)</h2>
                        <p class="text-xs text-gray-400">Yapımcı, yönetmen ve izleyiciler tarafından girilen film, röportaj ve sinema yazılarını onaylayın veya reddedin.</p>
                    </div>
                    <span class="text-xs bg-secondary/20 text-secondary px-3 py-1 rounded-full font-semibold">
                        {{ $pendingFilms->count() + $pendingInterviews->count() + $pendingArticles->count() }} Bekleyen Kayıt
                    </span>
                </div>

                @php $statusLabelMap = ['pending' => 'Onay Bekliyor', 'approved' => 'Yayında', 'rejected' => 'Reddedildi']; @endphp
                <!-- Pending Films -->
                <div class="space-y-3">
                    <h3 class="text-sm font-semibold text-primary">Onay Bekleyen Filmler ({{ $pendingFilms->count() }})</h3>
                    @forelse($pendingFilms as $pFilm)
                        <div class="bg-gray-900/70 border border-gray-800 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <div class="font-semibold text-white text-sm">{{ $pFilm->title }} ({{ $pFilm->year }})</div>
                                <div class="text-xs text-gray-400">Yönetmen: {{ $pFilm->director }} • Tür: {{ $pFilm->genre }} • Ülke: {{ $pFilm->country }}</div>
                                <p class="text-xs text-gray-300 mt-1 line-clamp-2">{{ $pFilm->description }}</p>
                                @php $statItem = $pFilm; @endphp
                                @if($statItem->moderationLogs->isNotEmpty())
                                    <p class="text-xs text-amber-300 mt-1">Son moderasyon notu: {{ $statItem->moderationLogs->first()->note ?? '—' }}</p>
                                    <details class="mt-1">
                                        <summary class="text-[11px] text-gray-400 hover:text-primary cursor-pointer">Moderasyon geçmişi ({{ $statItem->moderationLogs->count() }})</summary>
                                        <ul class="mt-1 space-y-1 text-[11px] text-gray-400">
                                            @foreach($statItem->moderationLogs->take(5) as $log)
                                                <li>{{ $log->created_at?->format('d.m.Y H:i') }} • {{ $log->moderator?->name ?? 'Editör' }} • {{ $log->action }} @if($log->note) — “{{ $log->note }}” @endif</li>
                                            @endforeach
                                        </ul>
                                    </details>
                                @endif
                                <span class="inline-block text-[10px] font-semibold border px-2 py-0.5 rounded-full mt-1 bg-gray-800 text-gray-300 border-gray-700">{{ $statusLabelMap[$pFilm->status] ?? $pFilm->status }}</span>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <a href="{{ route('dashboard.films.edit', $pFilm) }}" class="btn btn-sm btn-outline text-xs">{{ $pFilm->status === 'rejected' ? '✎ Düzenle ve yeniden gönder' : '✎ Düzenle' }}</a>
                                <form method="POST" action="{{ route('dashboard.moderate') }}">
                                    @csrf
                                    <input type="hidden" name="type" value="film">
                                    <input type="hidden" name="id" value="{{ $pFilm->id }}">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="text" name="note" maxlength="1000" placeholder="Not (opsiyonel)" class="bg-gray-950 border border-gray-700 rounded-lg px-2 py-1.5 text-xs text-white w-36">
                                    <button type="submit" class="btn btn-sm bg-success text-white text-xs">✓ Onayla</button>
                                </form>
                                <form method="POST" action="{{ route('dashboard.moderate') }}">
                                    @csrf
                                    <input type="hidden" name="type" value="film">
                                    <input type="hidden" name="id" value="{{ $pFilm->id }}">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="text" name="note" required maxlength="1000" placeholder="Red nedeni (zorunlu)" class="bg-gray-950 border border-gray-700 rounded-lg px-2 py-1.5 text-xs text-white w-44">
                                    <button type="submit" class="btn btn-sm bg-danger text-white text-xs">✗ Reddet</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400">Şu anda onay bekleyen film bulunmuyor.</p>
                    @endforelse
                </div>

                <!-- Pending Interviews -->
                <div class="space-y-3 pt-4 border-t border-gray-800">
                    <h3 class="text-sm font-semibold text-primary">Onay Bekleyen Röportajlar ({{ $pendingInterviews->count() }})</h3>
                    @forelse($pendingInterviews as $pInt)
                        <div class="bg-gray-900/70 border border-gray-800 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <div class="font-semibold text-white text-sm">{{ $pInt->title }}</div>
                                <div class="text-xs text-gray-400">
                                    Konuk: {{ $pInt->interviewee_name }} ({{ $pInt->interviewee_role }}) • Film: {{ $pInt->film?->title }}
                                </div>
                                <p class="text-xs text-gray-300 mt-1 line-clamp-2">{{ $pInt->excerpt }}</p>
                                @php $statItem = $pInt; @endphp
                                @if($statItem->moderationLogs->isNotEmpty())
                                    <p class="text-xs text-amber-300 mt-1">Son moderasyon notu: {{ $statItem->moderationLogs->first()->note ?? '—' }}</p>
                                    <details class="mt-1">
                                        <summary class="text-[11px] text-gray-400 hover:text-primary cursor-pointer">Moderasyon geçmişi ({{ $statItem->moderationLogs->count() }})</summary>
                                        <ul class="mt-1 space-y-1 text-[11px] text-gray-400">
                                            @foreach($statItem->moderationLogs->take(5) as $log)
                                                <li>{{ $log->created_at?->format('d.m.Y H:i') }} • {{ $log->moderator?->name ?? 'Editör' }} • {{ $log->action }} @if($log->note) — “{{ $log->note }}” @endif</li>
                                            @endforeach
                                        </ul>
                                    </details>
                                @endif
                                <span class="inline-block text-[10px] font-semibold border px-2 py-0.5 rounded-full mt-1 bg-gray-800 text-gray-300 border-gray-700">{{ $statusLabelMap[$pInt->status] ?? $pInt->status }}</span>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <a href="{{ route('dashboard.interviews.edit', $pInt) }}" class="btn btn-sm btn-outline text-xs">{{ $pInt->status === 'rejected' ? '✎ Düzenle ve yeniden gönder' : '✎ Düzenle' }}</a>
                                <form method="POST" action="{{ route('dashboard.moderate') }}">
                                    @csrf
                                    <input type="hidden" name="type" value="interview">
                                    <input type="hidden" name="id" value="{{ $pInt->id }}">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="text" name="note" maxlength="1000" placeholder="Not (opsiyonel)" class="bg-gray-950 border border-gray-700 rounded-lg px-2 py-1.5 text-xs text-white w-36">
                                    <button type="submit" class="btn btn-sm bg-success text-white text-xs">✓ Onayla</button>
                                </form>
                                <form method="POST" action="{{ route('dashboard.moderate') }}">
                                    @csrf
                                    <input type="hidden" name="type" value="interview">
                                    <input type="hidden" name="id" value="{{ $pInt->id }}">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="text" name="note" required maxlength="1000" placeholder="Red nedeni (zorunlu)" class="bg-gray-950 border border-gray-700 rounded-lg px-2 py-1.5 text-xs text-white w-44">
                                    <button type="submit" class="btn btn-sm bg-danger text-white text-xs">✗ Reddet</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400">Şu anda onay bekleyen röportaj bulunmuyor.</p>
                    @endforelse
                </div>

                <!-- Pending Articles -->
                <div class="space-y-3 pt-4 border-t border-gray-800">
                    <h3 class="text-sm font-semibold text-primary">Onay Bekleyen Sinema Yazıları ({{ $pendingArticles->count() }})</h3>
                    @forelse($pendingArticles as $pArt)
                        <div class="bg-gray-900/70 border border-gray-800 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <div class="font-semibold text-white text-sm">{{ $pArt->title }}</div>
                                <div class="text-xs text-gray-400">
                                    Yazar: {{ $pArt->author?->name }} • Kategori: {{ $pArt->category }}
                                </div>
                                <p class="text-xs text-gray-300 mt-1 line-clamp-2">{{ $pArt->excerpt }}</p>
                                @php $statItem = $pArt; @endphp
                                @if($statItem->moderationLogs->isNotEmpty())
                                    <p class="text-xs text-amber-300 mt-1">Son moderasyon notu: {{ $statItem->moderationLogs->first()->note ?? '—' }}</p>
                                    <details class="mt-1">
                                        <summary class="text-[11px] text-gray-400 hover:text-primary cursor-pointer">Moderasyon geçmişi ({{ $statItem->moderationLogs->count() }})</summary>
                                        <ul class="mt-1 space-y-1 text-[11px] text-gray-400">
                                            @foreach($statItem->moderationLogs->take(5) as $log)
                                                <li>{{ $log->created_at?->format('d.m.Y H:i') }} • {{ $log->moderator?->name ?? 'Editör' }} • {{ $log->action }} @if($log->note) — “{{ $log->note }}” @endif</li>
                                            @endforeach
                                        </ul>
                                    </details>
                                @endif
                                <span class="inline-block text-[10px] font-semibold border px-2 py-0.5 rounded-full mt-1 bg-gray-800 text-gray-300 border-gray-700">{{ $statusLabelMap[$pArt->status] ?? $pArt->status }}</span>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <a href="{{ route('dashboard.articles.edit', $pArt) }}" class="btn btn-sm btn-outline text-xs">{{ $pArt->status === 'rejected' ? '✎ Düzenle ve yeniden gönder' : '✎ Düzenle' }}</a>
                                <form method="POST" action="{{ route('dashboard.moderate') }}">
                                    @csrf
                                    <input type="hidden" name="type" value="article">
                                    <input type="hidden" name="id" value="{{ $pArt->id }}">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="text" name="note" maxlength="1000" placeholder="Not (opsiyonel)" class="bg-gray-950 border border-gray-700 rounded-lg px-2 py-1.5 text-xs text-white w-36">
                                    <button type="submit" class="btn btn-sm bg-success text-white text-xs">✓ Onayla</button>
                                </form>
                                <form method="POST" action="{{ route('dashboard.moderate') }}">
                                    @csrf
                                    <input type="hidden" name="type" value="article">
                                    <input type="hidden" name="id" value="{{ $pArt->id }}">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="text" name="note" required maxlength="1000" placeholder="Red nedeni (zorunlu)" class="bg-gray-950 border border-gray-700 rounded-lg px-2 py-1.5 text-xs text-white w-44">
                                    <button type="submit" class="btn btn-sm bg-danger text-white text-xs">✗ Reddet</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400">Şu anda onay bekleyen sinema yazısı bulunmuyor.</p>
                    @endforelse
                </div>
            </section>
        @endif

        <!-- Benim İçeriklerim (onaycı olmayan kullanıcılar) -->
        @unless($user->canApproveContent())
            @if($pendingFilms->isNotEmpty() || $pendingInterviews->isNotEmpty() || $pendingArticles->isNotEmpty())
                @php $statusLabelMap = ['pending' => 'Onay Bekliyor', 'approved' => 'Yayında', 'rejected' => 'Reddedildi']; @endphp
                <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-5" aria-label="Benim içeriklerim">
                    <div>
                        <h2 class="text-lg font-bold text-white">📂 Benim İçeriklerim</h2>
                        <p class="text-xs text-gray-400 mt-1">Gönderdiğiniz içeriklerin durumu, editör notları ve geçmişi.</p>
                    </div>

                    @foreach([['films' => $pendingFilms, 'label' => '🎬 Filmlerim'], ['interviews' => $pendingInterviews, 'label' => '🎙️ Röportajlarım'], ['articles' => $pendingArticles, 'label' => '✍ Yazılarım']] as $group)
                        @if($group[array_key_first($group)]->isNotEmpty())
                            <div class="space-y-2">
                                <h3 class="text-sm font-semibold text-primary">{{ $group['label'] }} ({{ $group[array_key_first($group)]->count() }})</h3>
                                @foreach($group[array_key_first($group)] as $statItem)
                                    <div class="bg-gray-900/70 border border-gray-800 rounded-xl p-4 flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-semibold text-white text-sm">{{ $statItem->title }}</span>
                                                <span class="text-[10px] font-semibold border px-2 py-0.5 rounded-full {{ ($statItem->status ?? '') === 'approved' ? 'bg-success/20 text-success border-success/40' : (($statItem->status ?? '') === 'rejected' ? 'bg-danger/20 text-danger border-danger/40' : 'bg-secondary/20 text-secondary border-secondary/40') }}">
                                                    {{ $statusLabelMap[$statItem->status] ?? $statItem->status }}
                                                </span>
                                            </div>
                                            @if($statItem->moderationLogs->isNotEmpty())
                                                <p class="text-xs text-amber-300 mt-1">Son moderasyon notu: {{ $statItem->moderationLogs->first()->note ?? '—' }}</p>
                                                <details class="mt-1">
                                                    <summary class="text-[11px] text-gray-400 hover:text-primary cursor-pointer">Moderasyon geçmişi ({{ $statItem->moderationLogs->count() }})</summary>
                                                    <ul class="mt-1 space-y-1 text-[11px] text-gray-400">
                                                        @foreach($statItem->moderationLogs->take(5) as $log)
                                                            <li>{{ $log->created_at?->format('d.m.Y H:i') }} • {{ $log->moderator?->name ?? 'Editör' }} • {{ $log->action }} @if($log->note) — "{{ $log->note }}" @endif</li>
                                                        @endforeach
                                                    </ul>
                                                </details>
                                            @endif
                                        </div>
                                        <div class="shrink-0">
                                            @if($statItem instanceof \App\Models\Film)
                                                <a href="{{ route('dashboard.films.edit', $statItem) }}" class="btn btn-sm btn-outline text-xs">{{ $statItem->status === 'rejected' ? '✎ Düzenle ve yeniden gönder' : '✎ Düzenle' }}</a>
                                            @elseif($statItem instanceof \App\Models\Interview)
                                                <a href="{{ route('dashboard.interviews.edit', $statItem) }}" class="btn btn-sm btn-outline text-xs">{{ $statItem->status === 'rejected' ? '✎ Düzenle ve yeniden gönder' : '✎ Düzenle' }}</a>
                                            @elseif($statItem instanceof \App\Models\Article)
                                                <a href="{{ route('dashboard.articles.edit', $statItem) }}" class="btn btn-sm btn-outline text-xs">{{ $statItem->status === 'rejected' ? '✎ Düzenle ve yeniden gönder' : '✎ Düzenle' }}</a>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @endforeach
                </section>
            @endif
        @endunless

        <!-- 2. CONTENT ENTRY FORMS (Film, Interview, Cinema Article) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

            <!-- A) Film Bilgisi Ekleme (Yapimci, Yonetmen, WebAdmin, Admin) -->
            @if($user->canSubmitFilms())
                <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
                    <div>
                        <span class="text-[11px] font-semibold uppercase tracking-wider bg-primary/20 text-primary px-2.5 py-0.5 rounded-full">
                            Yapımcı / Yönetmen / Editör Rutini
                        </span>
                        <h2 class="text-lg font-bold text-white mt-2">🎬 Yeni Film Bilgisi Gir</h2>
                        <p class="text-xs text-gray-400">
                            {{ $user->canApproveContent() ? 'Girdiğiniz film doğrudan onaylanarak yayına alınır.' : 'Girdiğiniz film bilgileri Web Editörü (webadmin) onayından sonra yayına alınır.' }}
                        </p>
                    </div>

                    <form method="POST" action="{{ route('dashboard.films.store') }}" class="space-y-3 text-sm">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs text-gray-300 mb-1">Film Adı (Türkçe) *</label>
                                <input type="text" name="title" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-300 mb-1">Orijinal Adı</label>
                                <input type="text" name="original_title" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div>
                                <label class="block text-xs text-gray-300 mb-1">Yapım Yılı *</label>
                                <input type="number" name="year" value="2024" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-300 mb-1">Süre (dk)</label>
                                <input type="number" name="runtime" placeholder="148" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-300 mb-1">Ülke *</label>
                                <input type="text" name="country" placeholder="TR, US, FR..." required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-300 mb-1">Tür *</label>
                                <input type="text" name="genre" placeholder="Dram, Bilim-Kurgu..." required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs text-gray-300 mb-1">Yönetmen *</label>
                                <input type="text" name="director" value="{{ $user->role->value === 'yonetmen' ? $user->name : '' }}" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-300 mb-1">Senarist (Senaryo)</label>
                                <input type="text" name="writer" placeholder="Nuri Bilge Ceylan, Ebru Ceylan" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs text-gray-300 mb-1">Görüntü Yönetmeni (DoP)</label>
                                <input type="text" name="cinematographer" placeholder="Gökhan Tiryaki, Roger Deakins..." class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-300 mb-1">Özgün Müzik (Besteci)</label>
                                <input type="text" name="composer" placeholder="Hans Zimmer, Ryuichi Sakamoto..." class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs text-gray-300 mb-1">Oyuncu Kadrosu & Roller (Örn: Haluk Bilginer (Aydın), Melisa Sözen (Nihal))</label>
                            <input type="text" name="cast" placeholder="Haluk Bilginer (Aydın), Melisa Sözen (Nihal), Demet Akbağ (Necla)" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs text-gray-300 mb-1">Afiş URL (Poster)</label>
                                <input type="url" name="poster_url" placeholder="https://image.tmdb.org/t/p/w500/..." class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-300 mb-1">Fragman URL (YouTube)</label>
                                <input type="url" name="trailer_url" placeholder="https://www.youtube.com/watch?v=..." class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs text-gray-300 mb-1">Film Özeti (Sinopsis) *</label>
                            <textarea name="description" rows="3" required class="w-full bg-gray-900 border border-gray-700 rounded-lg p-3 text-white"></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-full text-sm">
                            {{ $user->canApproveContent() ? 'Filmi Kaydet ve Yayınla' : 'Filmi Onaya Gönder' }}
                        </button>
                    </form>
                </section>
            @endif

            <!-- B) Yönetmen & Oyuncu Röportajı Ekleme (Yonetmen, Yapimci, WebAdmin, Admin) -->
            @if($user->canSubmitInterviews())
                <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
                    <div>
                        <span class="text-[11px] font-semibold uppercase tracking-wider bg-secondary/20 text-secondary px-2.5 py-0.5 rounded-full">
                            Röportaj & Söyleşi Rutini
                        </span>
                        <h2 class="text-lg font-bold text-white mt-2">🎙️ Filme Yönetmen / Oyuncu Röportajı Ekle</h2>
                        <p class="text-xs text-gray-400">
                            Seçilen filmin detay sayfasında ve ilgili sanatçının filmografisinde yayınlanacak söyleşiyi girin.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('dashboard.interviews.store') }}" class="space-y-3 text-sm">
                        @csrf
                        <div>
                            <label class="block text-xs text-gray-300 mb-1">İlgili Film *</label>
                            <select name="film_id" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                                @foreach($films as $fItem)
                                    <option value="{{ $fItem->id }}">{{ $fItem->title }} ({{ $fItem->year }} - {{ $fItem->director }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs text-gray-300 mb-1">Röportaj Yapılan Kişi *</label>
                                <input type="text" name="interviewee_name" placeholder="Örn: Christopher Nolan, Leonardo DiCaprio" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-300 mb-1">Kişinin Rolü *</label>
                                <select name="interviewee_role" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                                    <option value="yonetmen">Yönetmen</option>
                                    <option value="oyuncu">Oyuncu</option>
                                    <option value="yapimci">Yapımcı</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs text-gray-300 mb-1">Röportaj Başlığı *</label>
                            <input type="text" name="title" placeholder="Örn: Zamanın Katmanları ve Rüya Mimarisi Üzerine Söyleşi" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                        </div>

                        <div>
                            <label class="block text-xs text-gray-300 mb-1">Kısa Özet (Spot Metni)</label>
                            <input type="text" name="excerpt" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                        </div>

                        <div>
                            <label class="block text-xs text-gray-300 mb-1">Röportaj Metni (Soru & Cevaplar) *</label>
                            <textarea name="content" rows="4" required class="w-full bg-gray-900 border border-gray-700 rounded-lg p-3 text-white"></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-full text-sm">
                            {{ $user->canApproveContent() ? 'Röportajı Yayınla' : 'Röportajı Onaya Gönder' }}
                        </button>
                    </form>
                </section>
            @endif

        </div>

        <!-- C) Sinema Yazısı / Makale Ekleme (Tüm Roller) -->
        <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
            <div>
                <span class="text-[11px] font-semibold uppercase tracking-wider bg-primary/20 text-primary px-2.5 py-0.5 rounded-full">
                    Sinema Kültürü & Kuram Alanı
                </span>
                <h2 class="text-lg font-bold text-white mt-2">✒️ Yeni Sinema Yazısı / Makale Kaleme Al</h2>
                <p class="text-xs text-gray-400">
                    Sinema akımları, yönetmen dünyaları, kuramsal analizler veya tekil bir film üzerine kapsamlı sinema yazısı ekleyin.
                </p>
            </div>

            <form method="POST" action="{{ route('dashboard.articles.store') }}" class="space-y-4 text-sm">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs text-gray-300 mb-1">Yazı Başlığı *</label>
                        <input type="text" name="title" required placeholder="Örn: Modern Sinemada Sessizliğin Estetiği" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-300 mb-1">Kategori *</label>
                        <select name="category" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                            <option value="Yönetmen Sineması">Yönetmen Sineması</option>
                            <option value="Film Analizi">Film Analizi</option>
                            <option value="Akımlar & Kuram">Akımlar & Kuram</option>
                            <option value="Festival Günlüğü">Festival Günlüğü</option>
                            <option value="Sinema Tarihi">Sinema Tarihi</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-300 mb-1">İlgili Film (Opsiyonel)</label>
                        <select name="film_id" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                            <option value="">— Genel Sinema Yazısı —</option>
                            @foreach($films as $fItem)
                                <option value="{{ $fItem->id }}">{{ $fItem->title }} ({{ $fItem->year }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs text-gray-300 mb-1">Kısa Özet (Giriş Spotu)</label>
                    <input type="text" name="excerpt" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                </div>

                <div>
                    <label class="block text-xs text-gray-300 mb-1">Sinema Yazısı İçeriği *</label>
                    <textarea name="content" rows="5" required placeholder="Sinema yazınızı buraya girin..." class="w-full bg-gray-900 border border-gray-700 rounded-lg p-3 text-white"></textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="btn btn-primary text-sm">
                        {{ $user->canApproveContent() ? 'Sinema Yazısını Yayınla' : 'Sinema Yazısını Editör Onayına Gönder' }}
                    </button>
                </div>
            </form>
        </section>

        <!-- D) Günün Filmi Vitrin Seçimi & Koleksiyon Oluşturucu -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            @if($user->canApproveContent())
                <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
                    <div>
                        <span class="text-[11px] font-semibold uppercase tracking-wider bg-amber-500/20 text-amber-300 px-2.5 py-0.5 rounded-full">
                            Küratöryel Vitrin (WebAdmin & Admin)
                        </span>
                        <h2 class="text-lg font-bold text-white mt-2">🌟 Günün Filmini Belirle (Film of the Day)</h2>
                        <p class="text-xs text-gray-400">Ana sayfanın en üstünde yer alacak "Günün Filmi"ni ve küratörün seçim gerekçesini güncelleyin.</p>
                    </div>

                    <form method="POST" action="{{ route('dashboard.film-of-the-day') }}" class="space-y-3 text-sm">
                        @csrf
                        <div>
                            <label class="block text-xs text-gray-300 mb-1">Vitrine Çıkarılacak Film *</label>
                            <select name="film_id" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                                @foreach($films as $fItem)
                                    <option value="{{ $fItem->id }}">{{ $fItem->title }} ({{ $fItem->year }} — {{ $fItem->director }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-300 mb-1">Küratörün Sunumu ("Neden İzlemeli?") *</label>
                            <textarea name="curator_pitch" rows="3" required placeholder="Bu filmin sinema tarihindeki yeri, görsel dili ve bugün neden izlenmesi gerektiği üzerine 2-3 cümlelik küratör notu..." class="w-full bg-gray-900 border border-gray-700 rounded-lg p-3 text-white"></textarea>
                        </div>
                        <button type="submit" class="w-full btn btn-primary">Günün Filmi Olarak Vitrine Al</button>
                    </form>
                </section>
            @endif

            <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4 {{ ! $user->canApproveContent() ? 'lg:col-span-2' : '' }}">
                <div>
                    <span class="text-[11px] font-semibold uppercase tracking-wider bg-secondary/20 text-secondary px-2.5 py-0.5 rounded-full">
                        Sinema Kürasyonu & Seçkiler
                    </span>
                    <h2 class="text-lg font-bold text-white mt-2">🎞️ Yeni Tematik Film Seçkisi (Koleksiyon) Oluştur</h2>
                    <p class="text-xs text-gray-400">Belirli bir tema, akım veya yönetmen etrafında küratöryel bir film listesi hazırlayın.</p>
                </div>

                <form method="POST" action="{{ route('dashboard.collections.store') }}" class="space-y-3 text-sm">
                    @csrf
                    <div>
                        <label class="block text-xs text-gray-300 mb-1">Seçki / Liste Başlığı *</label>
                        <input type="text" name="title" required placeholder="Örn: Anadolu Bozkırında Varoluş ve Taşra Seçkisi" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-300 mb-1">Seçki Açıklaması *</label>
                        <textarea name="description" rows="2" required placeholder="Bu seçkideki filmleri bir araya getiren sinematografik ve tematik bağ..." class="w-full bg-gray-900 border border-gray-700 rounded-lg p-3 text-white"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-300 mb-1">Seçkiye Eklenecek Filmler (Ctrl/Cmd ile birden fazla seçebilirsiniz) *</label>
                        <select name="film_ids[]" multiple required size="4" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white text-xs">
                            @foreach($films as $fItem)
                                <option value="{{ $fItem->id }}">{{ $fItem->title }} ({{ $fItem->year }} — {{ $fItem->director }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-300 mb-1">Küratör Notu (Opsiyonel)</label>
                        <input type="text" name="curator_note" placeholder="Seçkideki eserler için ortak küratör notu" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                    </div>
                    <button type="submit" class="w-full btn btn-primary">Film Seçkisini Oluştur ve Yayınla</button>
                </form>
            </section>
        </div>

        <!-- 3. USER & ROLE MANAGEMENT (Admin Only) -->
        @if($user->canManageUsers())
            <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
                <div>
                    <h2 class="text-lg font-bold text-white">👥 Kullanıcı ve Rol Yönetimi (Sadece Admin)</h2>
                    <p class="text-xs text-gray-400">Kullanıcıların sistemdeki görevlerini (`admin`, `webadmin`, `yonetmen`, `yapimci`, `izleyici`) atayın.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-gray-800 text-xs text-gray-400 uppercase">
                                <th class="py-3 px-3">Kullanıcı</th>
                                <th class="py-3 px-3">E-posta</th>
                                <th class="py-3 px-3">Mevcut Rol</th>
                                <th class="py-3 px-3">Rol Değiştir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-800/70">
                            @foreach($allUsers as $uItem)
                                <tr>
                                    <td class="py-2.5 px-3 font-medium text-white">
                                        <a href="{{ route('users.show', $uItem->id) }}" class="hover:text-primary underline decoration-gray-700">{{ $uItem->name }}</a>
                                    </td>
                                    <td class="py-2.5 px-3 text-gray-400 text-xs">{{ $uItem->email }}</td>
                                    <td class="py-2.5 px-3">
                                        <span class="text-xs bg-primary/20 text-primary px-2.5 py-0.5 rounded-full font-semibold">
                                            {{ $uItem->role->value }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <form method="POST" action="{{ route('dashboard.users.role', $uItem->id) }}" class="flex items-center gap-2">
                                            @csrf
                                            @method('PUT')
                                            <select name="role" class="bg-gray-900 border border-gray-700 rounded-lg px-2.5 py-1 text-xs text-white">
                                                @foreach($roles as $rOpt)
                                                    <option value="{{ $rOpt->value }}" @selected($uItem->role === $rOpt)>
                                                        {{ $rOpt->value }} — {{ $rOpt->label() }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-outline text-xs">Kaydet</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

    </main>
</div>
@endsection
