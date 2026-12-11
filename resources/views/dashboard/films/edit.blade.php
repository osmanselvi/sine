@extends('layouts.app')

@section('title', 'Film Düzenle - ' . $film->title . ' | Cinema Culture')

@section('content')
<div class="min-h-screen bg-background text-text">
    <header class="border-b border-gray-700 bg-card/50 backdrop-blur py-4 sticky top-0 z-30">
        <div class="max-w-5xl mx-auto px-4 flex items-center justify-between gap-4">
            <a href="{{ route('dashboard') }}" class="text-sm text-gray-300 hover:text-primary">← Dashboard'a Dön</a>
            <a href="{{ route('films.show', $film->slug) }}" class="btn btn-sm btn-outline">Filmi Görüntüle</a>
        </div>
    </header>

    <main class="py-8 max-w-5xl mx-auto px-4 space-y-6">
        <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-2">
            <div class="flex items-center gap-3 flex-wrap">
                <h1 class="text-2xl font-bold text-white">🎬 Film Düzenle</h1>
                @php
                    $statusStyles = [
                        'approved' => 'bg-success/20 text-success border-success/40',
                        'pending' => 'bg-secondary/20 text-secondary border-secondary/40',
                        'rejected' => 'bg-danger/20 text-danger border-danger/40',
                    ];
                    $statusLabels = ['approved' => 'Yayında', 'pending' => 'Onay Bekliyor', 'rejected' => 'Reddedildi'];
                @endphp
                <span class="text-xs font-semibold border px-3 py-1 rounded-full {{ $statusStyles[$film->status] ?? 'bg-gray-800 text-gray-300 border-gray-700' }}">
                    {{ $statusLabels[$film->status] ?? ucfirst($film->status ?? 'taslak') }}
                </span>
            </div>
            <p class="text-sm text-gray-400">{{ $film->title }} ({{ $film->year }}) • Slug: <code class="text-gray-300">{{ $film->slug }}</code></p>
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

        <form method="POST" action="{{ route('dashboard.films.update', $film) }}" class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4 text-sm">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="title" class="block text-xs text-gray-300 mb-1">Film Adı (Türkçe) *</label>
                    <input id="title" type="text" name="title" value="{{ old('title', $film->title) }}" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                    @error('title') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="original_title" class="block text-xs text-gray-300 mb-1">Orijinal Adı</label>
                    <input id="original_title" type="text" name="original_title" value="{{ old('original_title', $film->original_title) }}" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div>
                    <label for="year" class="block text-xs text-gray-300 mb-1">Yapım Yılı *</label>
                    <input id="year" type="number" name="year" value="{{ old('year', $film->year) }}" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                </div>
                <div>
                    <label for="runtime" class="block text-xs text-gray-300 mb-1">Süre (dk)</label>
                    <input id="runtime" type="number" name="runtime" value="{{ old('runtime', $film->runtime) }}" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                </div>
                <div>
                    <label for="country" class="block text-xs text-gray-300 mb-1">Ülke *</label>
                    <input id="country" type="text" name="country" value="{{ old('country', $film->country) }}" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                </div>
                <div>
                    <label for="genre" class="block text-xs text-gray-300 mb-1">Tür *</label>
                    <input id="genre" type="text" name="genre" value="{{ old('genre', $film->genre) }}" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="director" class="block text-xs text-gray-300 mb-1">Yönetmen *</label>
                    <input id="director" type="text" name="director" value="{{ old('director', $film->director) }}" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                </div>
                <div>
                    <label for="writer" class="block text-xs text-gray-300 mb-1">Senarist</label>
                    <input id="writer" type="text" name="writer" value="{{ old('writer', $film->writer) }}" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="cinematographer" class="block text-xs text-gray-300 mb-1">Görüntü Yönetmeni</label>
                    <input id="cinematographer" type="text" name="cinematographer" value="{{ old('cinematographer', $film->cinematographer) }}" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                </div>
                <div>
                    <label for="composer" class="block text-xs text-gray-300 mb-1">Özgün Müzik</label>
                    <input id="composer" type="text" name="composer" value="{{ old('composer', $film->composer) }}" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                </div>
            </div>

            <div>
                <label for="cast" class="block text-xs text-gray-300 mb-1">Oyuncu Kadrosu & Roller</label>
                <input id="cast" type="text" name="cast" value="{{ old('cast', $film->cast) }}" placeholder="Oyuncu (Karakter), ..." class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="poster_url" class="block text-xs text-gray-300 mb-1">Afiş URL</label>
                    <input id="poster_url" type="url" name="poster_url" value="{{ old('poster_url', $film->poster_url) }}" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                </div>
                <div>
                    <label for="backdrop_url" class="block text-xs text-gray-300 mb-1">Backdrop (Sahne Görseli) URL</label>
                    <input id="backdrop_url" type="url" name="backdrop_url" value="{{ old('backdrop_url', $film->backdrop_url) }}" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                </div>
                <div>
                    <label for="trailer_url" class="block text-xs text-gray-300 mb-1">Fragman URL</label>
                    <input id="trailer_url" type="url" name="trailer_url" value="{{ old('trailer_url', $film->trailer_url) }}" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                </div>
            </div>

            <div>
                <label for="description" class="block text-xs text-gray-300 mb-1">Film Özeti *</label>
                <textarea id="description" name="description" rows="5" required class="w-full bg-gray-900 border border-gray-700 rounded-lg p-3 text-white">{{ old('description', $film->description) }}</textarea>
            </div>

            @if($film->writers->isNotEmpty() || $film->cinematographers->isNotEmpty() || $film->composers->isNotEmpty() || $film->actors->isNotEmpty())
                <div class="bg-gray-900/60 border border-gray-800 rounded-xl p-4 space-y-2">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-gray-400">Mevcut Ekip Bağlantıları</h2>
                    <div class="flex flex-wrap gap-2 text-xs">
                        @foreach($film->writers as $person)
                            <span class="bg-gray-800 text-gray-200 px-2 py-1 rounded">Senarist: {{ $person->name }}</span>
                        @endforeach
                        @foreach($film->cinematographers as $person)
                            <span class="bg-gray-800 text-gray-200 px-2 py-1 rounded">DoP: {{ $person->name }}</span>
                        @endforeach
                        @foreach($film->composers as $person)
                            <span class="bg-gray-800 text-gray-200 px-2 py-1 rounded">Müzik: {{ $person->name }}</span>
                        @endforeach
                        @foreach($film->actors as $person)
                            <span class="bg-gray-800 text-gray-200 px-2 py-1 rounded">{{ $person->name }}@if($person->pivot->character_name) ({{ $person->pivot->character_name }})@endif</span>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('dashboard') }}" class="btn btn-outline">Vazgeç</a>
                <button type="submit" class="btn btn-primary">Değişiklikleri Kaydet</button>
            </div>
        </form>

        <!-- Film Kareleri Yönetimi -->
        <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4 text-sm" aria-label="Film kareleri">
            <div class="flex items-center justify-between gap-3 flex-wrap">
                <h2 class="text-lg font-bold text-white">🎞️ Film Kareleri</h2>
                <span class="text-xs text-gray-400">{{ $film->stills->count() }} kare</span>
            </div>

            <div class="space-y-3">
                @forelse($film->stills as $still)
                    <form method="POST" action="{{ route('dashboard.stills.update', $still) }}" class="bg-gray-900/60 border border-gray-800 rounded-xl p-3 flex flex-col sm:flex-row gap-3 sm:items-end">
                        @csrf
                        @method('PUT')
                        <img src="{{ $still->image_url }}" alt="{{ e($still->caption ?: 'Film karesi') }}" class="w-24 h-14 object-cover rounded-lg bg-gray-950 shrink-0" loading="lazy" onerror="this.style.display='none'">
                        <div class="flex-1 min-w-0">
                            <label class="block text-[11px] text-gray-400 mb-1" for="still-caption-{{ $still->id }}">Açıklama</label>
                            <input id="still-caption-{{ $still->id }}" type="text" name="caption" value="{{ $still->caption }}" maxlength="255" class="w-full bg-gray-950 border border-gray-700 rounded-lg px-2 py-1.5 text-white text-xs">
                        </div>
                        <div class="w-24">
                            <label class="block text-[11px] text-gray-400 mb-1" for="still-order-{{ $still->id }}">Sıra</label>
                            <input id="still-order-{{ $still->id }}" type="number" name="sort_order" value="{{ $still->sort_order }}" min="0" max="9999" class="w-full bg-gray-950 border border-gray-700 rounded-lg px-2 py-1.5 text-white text-xs">
                        </div>
                        <div class="flex gap-2 shrink-0">
                            <button type="submit" class="btn btn-sm btn-primary text-xs">Güncelle</button>
                            <button type="submit" form="delete-still-{{ $still->id }}" class="btn btn-sm bg-danger text-white text-xs">Sil</button>
                        </div>
                    </form>
                    <form id="delete-still-{{ $still->id }}" method="POST" action="{{ route('dashboard.stills.destroy', $still) }}" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                @empty
                    <p class="text-xs text-gray-400">Bu filme henüz kare eklenmemiş.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('dashboard.films.stills.store', $film) }}" class="border-t border-gray-800 pt-4 grid grid-cols-1 sm:grid-cols-4 gap-2 items-end">
                @csrf
                <div class="sm:col-span-2">
                    <label class="block text-[11px] text-gray-400 mb-1" for="new-still-url">Görsel URL *</label>
                    <input id="new-still-url" type="url" name="image_url" required placeholder="https://..." class="w-full bg-gray-900 border border-gray-700 rounded-lg px-2 py-1.5 text-white text-xs">
                </div>
                <div>
                    <label class="block text-[11px] text-gray-400 mb-1" for="new-still-caption">Açıklama</label>
                    <input id="new-still-caption" type="text" name="caption" maxlength="255" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-2 py-1.5 text-white text-xs">
                </div>
                <button type="submit" class="btn btn-sm bg-secondary text-white text-xs">＋ Kare Ekle</button>
            </form>
        </section>

        <!-- Ödül Yönetimi (yalnızca onaycılar) -->
        <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4 text-sm" aria-label="Film ödülleri">
            <div class="flex items-center justify-between gap-3 flex-wrap">
                <h2 class="text-lg font-bold text-white">🏆 Ödüller</h2>
                <span class="text-xs text-gray-400">{{ $film->awards->count() }} kayıt</span>
            </div>

            @if(auth()->user()->canApproveContent())
                <div class="space-y-3">
                    @forelse($film->awards as $award)
                        <form method="POST" action="{{ route('dashboard.awards.update', $award) }}" class="bg-gray-900/60 border border-gray-800 rounded-xl p-3 grid grid-cols-2 lg:grid-cols-6 gap-2 items-end">
                            @csrf
                            @method('PUT')
                            <div>
                                <label class="block text-[11px] text-gray-400 mb-1" for="award-festival-{{ $award->id }}">Festival</label>
                                <input id="award-festival-{{ $award->id }}" type="text" name="festival_name" value="{{ $award->festival_name }}" required maxlength="150" class="w-full bg-gray-950 border border-gray-700 rounded-lg px-2 py-1.5 text-white text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] text-gray-400 mb-1" for="award-name-{{ $award->id }}">Ödül Adı</label>
                                <input id="award-name-{{ $award->id }}" type="text" name="award_name" value="{{ $award->award_name }}" required maxlength="200" class="w-full bg-gray-950 border border-gray-700 rounded-lg px-2 py-1.5 text-white text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] text-gray-400 mb-1" for="award-year-{{ $award->id }}">Yıl</label>
                                <input id="award-year-{{ $award->id }}" type="number" name="year" value="{{ $award->year }}" required min="1920" max="2030" class="w-full bg-gray-950 border border-gray-700 rounded-lg px-2 py-1.5 text-white text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] text-gray-400 mb-1" for="award-result-{{ $award->id }}">Sonuç</label>
                                <select id="award-result-{{ $award->id }}" name="result" required class="w-full bg-gray-950 border border-gray-700 rounded-lg px-2 py-1.5 text-white text-xs">
                                    <option value="winner" @selected($award->result === 'winner')>Kazanan</option>
                                    <option value="nominee" @selected($award->result === 'nominee')>Aday</option>
                                    <option value="official_selection" @selected($award->result === 'official_selection')>Resmî Seçki</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] text-gray-400 mb-1" for="award-person-{{ $award->id }}">Kişi (opsiyonel)</label>
                                <select id="award-person-{{ $award->id }}" name="person_id" class="w-full bg-gray-950 border border-gray-700 rounded-lg px-2 py-1.5 text-white text-xs">
                                    <option value="">— Yok —</option>
                                    @foreach($people as $personOption)
                                        <option value="{{ $personOption->id }}" @selected((int) $award->person_id === $personOption->id)>{{ $personOption->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="flex gap-2">
                                <button type="submit" class="btn btn-sm btn-primary text-xs flex-1">Güncelle</button>
                                <button type="submit" form="delete-award-{{ $award->id }}" class="btn btn-sm bg-danger text-white text-xs">Sil</button>
                            </div>
                        </form>
                        <form id="delete-award-{{ $award->id }}" method="POST" action="{{ route('dashboard.awards.destroy', $award) }}" class="hidden">
                            @csrf
                            @method('DELETE')
                        </form>
                    @empty
                        <p class="text-xs text-gray-400">Bu filme henüz ödül kaydı girilmemiş.</p>
                    @endforelse
                </div>

                <form method="POST" action="{{ route('dashboard.films.awards.store', $film) }}" class="border-t border-gray-800 pt-4 grid grid-cols-2 lg:grid-cols-6 gap-2 items-end">
                    @csrf
                    <div>
                        <label class="block text-[11px] text-gray-400 mb-1" for="new-award-festival">Festival *</label>
                        <input id="new-award-festival" type="text" name="festival_name" required maxlength="150" placeholder="örn. Cannes Film Festivali" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-2 py-1.5 text-white text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] text-gray-400 mb-1" for="new-award-name">Ödül Adı *</label>
                        <input id="new-award-name" type="text" name="award_name" required maxlength="200" placeholder="örn. En İyi Film" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-2 py-1.5 text-white text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] text-gray-400 mb-1" for="new-award-year">Yıl *</label>
                        <input id="new-award-year" type="number" name="year" required min="1920" max="2030" placeholder="2024" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-2 py-1.5 text-white text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] text-gray-400 mb-1" for="new-award-result">Sonuç *</label>
                        <select id="new-award-result" name="result" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-2 py-1.5 text-white text-xs">
                            <option value="winner">Kazanan</option>
                            <option value="nominee">Aday</option>
                            <option value="official_selection">Resmî Seçki</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] text-gray-400 mb-1" for="new-award-person">Kişi (opsiyonel)</label>
                        <select id="new-award-person" name="person_id" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-2 py-1.5 text-white text-xs">
                            <option value="">— Yok —</option>
                            @foreach($people as $personOption)
                                <option value="{{ $personOption->id }}">{{ $personOption->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm bg-secondary text-white text-xs">＋ Ödül Ekle</button>
                </form>
            @else
                <p class="text-xs text-gray-400">
                    Ödül yönetimi yalnızca editörler (WebAdmin/Admin) içindir.
                    @if($film->awards->isNotEmpty())
                        Mevcut kayıtlar: {{ $film->awards->pluck('festival_name')->unique()->join(', ') }}.
                    @endif
                </p>
            @endif
        </section>
    </main>
</div>
@endsection
