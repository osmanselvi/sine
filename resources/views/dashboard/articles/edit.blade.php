@extends('layouts.app')

@section('title', 'Sinema Yazısı Düzenle - ' . $article->title . ' | Cinema Culture')

@section('content')
<div class="min-h-screen bg-background text-text">
    <header class="border-b border-gray-700 bg-card/50 backdrop-blur py-4 sticky top-0 z-30">
        <div class="max-w-4xl mx-auto px-4 flex items-center justify-between gap-4">
            <a href="{{ route('dashboard') }}" class="text-sm text-gray-300 hover:text-primary">← Dashboard'a Dön</a>
            <a href="{{ route('articles.show', $article->slug) }}" class="btn btn-sm btn-outline">Yazıyı Görüntüle</a>
        </div>
    </header>

    <main class="py-8 max-w-4xl mx-auto px-4 space-y-6">
        <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-2">
            <div class="flex items-center gap-3 flex-wrap">
                <h1 class="text-2xl font-bold text-white">✍ Sinema Yazısı Düzenle</h1>
                @php
                    $statusStyles = [
                        'approved' => 'bg-success/20 text-success border-success/40',
                        'pending' => 'bg-secondary/20 text-secondary border-secondary/40',
                        'rejected' => 'bg-danger/20 text-danger border-danger/40',
                    ];
                    $statusLabels = ['approved' => 'Yayında', 'pending' => 'Onay Bekliyor', 'rejected' => 'Reddedildi'];
                @endphp
                <span class="text-xs font-semibold border px-3 py-1 rounded-full {{ $statusStyles[$article->status] ?? 'bg-gray-800 text-gray-300 border-gray-700' }}">
                    {{ $statusLabels[$article->status] ?? ucfirst($article->status ?? 'taslak') }}
                </span>
            </div>
            <p class="text-sm text-gray-400">{{ $article->title }} • Slug: <code class="text-gray-300">{{ $article->slug }}</code></p>
            @unless(auth()->user()->canApproveContent())
                <p class="text-xs text-amber-300 bg-amber-500/10 border border-amber-500/30 rounded-lg px-3 py-2">
                    Kaydettiğinizde değişiklikler yeniden editör onayına gönderilir; içerik yayından kalkar.
                </p>
            @endunless
            @if($errors->any())
                <div class="bg-danger/15 border border-danger/40 text-red-200 text-sm rounded-lg px-3 py-2">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>

        <form method="POST" action="{{ route('dashboard.articles.update', $article) }}" class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4 text-sm">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label for="title" class="block text-xs text-gray-300 mb-1">Başlık *</label>
                    <input id="title" type="text" name="title" value="{{ old('title', $article->title) }}" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                </div>
                <div>
                    <label for="category" class="block text-xs text-gray-300 mb-1">Kategori *</label>
                    <input id="category" type="text" name="category" value="{{ old('category', $article->category) }}" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="film_id" class="block text-xs text-gray-300 mb-1">İlgili Film (opsiyonel)</label>
                    <select id="film_id" name="film_id" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                        <option value="">— Film seçilmedi —</option>
                        @foreach($films as $fItem)
                            <option value="{{ $fItem->id }}" @selected((int) old('film_id', $article->film_id) === $fItem->id)>
                                {{ $fItem->title }} ({{ $fItem->year }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="cover_image" class="block text-xs text-gray-300 mb-1">Kapak Görseli URL</label>
                    <input id="cover_image" type="url" name="cover_image" value="{{ old('cover_image', $article->cover_image) }}" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                </div>
            </div>

            <div>
                <label for="excerpt" class="block text-xs text-gray-300 mb-1">Özet (boş bırakılırsa içerikten üretilir)</label>
                <textarea id="excerpt" name="excerpt" rows="2" maxlength="500" class="w-full bg-gray-900 border border-gray-700 rounded-lg p-3 text-white">{{ old('excerpt', $article->excerpt) }}</textarea>
            </div>

            <div>
                <label for="content" class="block text-xs text-gray-300 mb-1">
                    İçerik * <span class="text-gray-500">(Markdown desteklenir: ## başlık, **kalın**, &gt; alıntı, [[film:slug]] film kartı)</span>
                </label>
                <textarea id="content" name="content" rows="20" required class="w-full bg-gray-900 border border-gray-700 rounded-lg p-3 text-white font-mono text-xs leading-relaxed">{{ old('content', $article->content) }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('dashboard') }}" class="btn btn-outline">Vazgeç</a>
                <button type="submit" class="btn btn-primary">Değişiklikleri Kaydet</button>
            </div>
        </form>
    </main>
</div>
@endsection
