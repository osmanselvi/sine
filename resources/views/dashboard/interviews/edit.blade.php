@extends('layouts.app')

@section('title', 'Röportaj Düzenle - ' . $interview->title . ' | Cinema Culture')

@section('content')
<div class="min-h-screen bg-background text-text">
    <header class="border-b border-gray-700 bg-card/50 backdrop-blur py-4 sticky top-0 z-30">
        <div class="max-w-4xl mx-auto px-4 flex items-center justify-between gap-4">
            <a href="{{ route('dashboard') }}" class="text-sm text-gray-300 hover:text-primary">← Dashboard'a Dön</a>
            <a href="{{ route('interviews.show', $interview->slug) }}" class="btn btn-sm btn-outline">Röportajı Görüntüle</a>
        </div>
    </header>

    <main class="py-8 max-w-4xl mx-auto px-4 space-y-6">
        <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-2">
            <div class="flex items-center gap-3 flex-wrap">
                <h1 class="text-2xl font-bold text-white">🎙️ Röportaj Düzenle</h1>
                @php
                    $statusStyles = [
                        'approved' => 'bg-success/20 text-success border-success/40',
                        'pending' => 'bg-secondary/20 text-secondary border-secondary/40',
                        'rejected' => 'bg-danger/20 text-danger border-danger/40',
                    ];
                    $statusLabels = ['approved' => 'Yayında', 'pending' => 'Onay Bekliyor', 'rejected' => 'Reddedildi'];
                @endphp
                <span class="text-xs font-semibold border px-3 py-1 rounded-full {{ $statusStyles[$interview->status] ?? 'bg-gray-800 text-gray-300 border-gray-700' }}">
                    {{ $statusLabels[$interview->status] ?? ucfirst($interview->status ?? 'taslak') }}
                </span>
            </div>
            <p class="text-sm text-gray-400">{{ $interview->title }} • Slug: <code class="text-gray-300">{{ $interview->slug }}</code></p>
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

        <form method="POST" action="{{ route('dashboard.interviews.update', $interview) }}" class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4 text-sm">
            @csrf
            @method('PUT')

            <div>
                <label for="title" class="block text-xs text-gray-300 mb-1">Başlık *</label>
                <input id="title" type="text" name="title" value="{{ old('title', $interview->title) }}" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="interviewee_name" class="block text-xs text-gray-300 mb-1">Konuk Adı *</label>
                    <input id="interviewee_name" type="text" name="interviewee_name" value="{{ old('interviewee_name', $interview->interviewee_name) }}" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                </div>
                <div>
                    <label for="interviewee_role" class="block text-xs text-gray-300 mb-1">Konuk Rolü *</label>
                    @php $roleValue = old('interviewee_role', $interview->interviewee_role); @endphp
                    <select id="interviewee_role" name="interviewee_role" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                        <option value="yonetmen" @selected($roleValue === 'yonetmen')>Yönetmen</option>
                        <option value="oyuncu" @selected($roleValue === 'oyuncu')>Oyuncu</option>
                        <option value="yapimci" @selected($roleValue === 'yapimci')>Yapımcı</option>
                    </select>
                </div>
                <div>
                    <label for="film_id" class="block text-xs text-gray-300 mb-1">İlgili Film *</label>
                    <select id="film_id" name="film_id" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                        @foreach($films as $fItem)
                            <option value="{{ $fItem->id }}" @selected((int) old('film_id', $interview->film_id) === $fItem->id)>
                                {{ $fItem->title }} ({{ $fItem->year }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="excerpt" class="block text-xs text-gray-300 mb-1">Özet (boş bırakılırsa içerikten üretilir)</label>
                <textarea id="excerpt" name="excerpt" rows="2" maxlength="500" class="w-full bg-gray-900 border border-gray-700 rounded-lg p-3 text-white">{{ old('excerpt', $interview->excerpt) }}</textarea>
            </div>

            <div>
                <label for="content" class="block text-xs text-gray-300 mb-1">
                    İçerik * <span class="text-gray-500">(Soru: satırı ile sorular, Cevap: satırı ile yanıtlar; diğer paragraflar düz metin)</span>
                </label>
                <textarea id="content" name="content" rows="20" required class="w-full bg-gray-900 border border-gray-700 rounded-lg p-3 text-white font-mono text-xs leading-relaxed">{{ old('content', $interview->content) }}</textarea>
            </div>

            <div>
                <label for="video_url" class="block text-xs text-gray-300 mb-1">Video URL (opsiyonel)</label>
                <input id="video_url" type="url" name="video_url" value="{{ old('video_url', $interview->video_url) }}" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('dashboard') }}" class="btn btn-outline">Vazgeç</a>
                <button type="submit" class="btn btn-primary">Değişiklikleri Kaydet</button>
            </div>
        </form>
    </main>
</div>
@endsection
