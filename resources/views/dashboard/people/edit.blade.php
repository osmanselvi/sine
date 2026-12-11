@extends('layouts.app')

@section('title', 'Kişiyi Düzenle - ' . $person->name . ' | Cinema Culture')

@section('content')
<div class="min-h-screen bg-background text-text">
    <header class="border-b border-gray-700 bg-card/50 backdrop-blur py-4 sticky top-0 z-30">
        <div class="max-w-4xl mx-auto px-4 flex items-center justify-between gap-4">
            <a href="{{ route('dashboard.people.index') }}" class="text-sm text-gray-300 hover:text-primary">← Kişiler Listesine Dön</a>
            <a href="{{ route('people.show', $person->slug) }}" class="btn btn-sm btn-outline">Profili Görüntüle</a>
        </div>
    </header>

    <main class="py-8 max-w-4xl mx-auto px-4 space-y-6">
        @if(session('status'))
            <div class="bg-success/15 border border-success/40 text-success px-4 py-3 rounded-xl text-sm font-medium">
                ✓ {{ session('status') }}
            </div>
        @endif

        <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-2">
            <div class="flex items-center gap-4">
                @if($person->photo_url)
                    <img src="{{ $person->photo_url }}" alt="{{ $person->name }} fotoğrafı" class="w-16 h-16 rounded-full object-cover bg-gray-900 border border-gray-700" onerror="this.style.display='none'">
                @else
                    <span class="w-16 h-16 rounded-full bg-primary/20 text-primary flex items-center justify-center font-bold text-xl" aria-hidden="true">{{ strtoupper(mb_substr($person->name, 0, 1)) }}</span>
                @endif
                <div>
                    <h1 class="text-2xl font-bold text-white">👤 {{ $person->name }}</h1>
                    <p class="text-sm text-gray-400">Slug: <code class="text-gray-300">{{ $person->slug }}</code> (güncellemede korunur)</p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2 pt-2 text-[11px]">
                @foreach($filmographyCounts as $label => $count)
                    <span class="bg-gray-900 border border-gray-700 text-gray-300 px-2.5 py-1 rounded-full">{{ $label }}: {{ $count }} film</span>
                @endforeach
            </div>

            @if($errors->any())
                <div class="bg-danger/15 border border-danger/40 text-red-200 text-sm rounded-lg px-3 py-2 mt-3">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>

        <form method="POST" action="{{ route('dashboard.people.update', $person) }}" class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4 text-sm">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-xs text-gray-300 mb-1">Ad Soyad *</label>
                <input id="name" type="text" name="name" value="{{ old('name', $person->name) }}" required maxlength="255" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                <p class="text-[11px] text-gray-500 mt-1">İsim değişse de profil adresi (slug) korunur; mevcut bağlantılar kırılmaz.</p>
            </div>

            <div>
                <label for="bio" class="block text-xs text-gray-300 mb-1">Biyografi</label>
                <textarea id="bio" name="bio" rows="7" maxlength="5000" class="w-full bg-gray-900 border border-gray-700 rounded-lg p-3 text-white leading-relaxed">{{ old('bio', $person->bio) }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-1">
                    <label for="photo_url" class="block text-xs text-gray-300 mb-1">Fotoğraf URL</label>
                    <input id="photo_url" type="url" name="photo_url" value="{{ old('photo_url', $person->photo_url) }}" placeholder="https://..." class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                </div>
                <div>
                    <label for="birth_date" class="block text-xs text-gray-300 mb-1">Doğum Tarihi</label>
                    <input id="birth_date" type="date" name="birth_date" value="{{ old('birth_date', $person->birth_date?->format('Y-m-d')) }}" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                </div>
                <div>
                    <label for="country" class="block text-xs text-gray-300 mb-1">Ülke</label>
                    <input id="country" type="text" name="country" value="{{ old('country', $person->country) }}" maxlength="100" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white">
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('dashboard.people.index') }}" class="btn btn-outline">Vazgeç</a>
                <button type="submit" class="btn btn-primary">Değişiklikleri Kaydet</button>
            </div>
        </form>
    </main>
</div>
@endsection
