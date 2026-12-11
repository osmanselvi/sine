<!DOCTYPE html>
<html lang="tr" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Cinema Culture - Sinema Kültür Platformu')</title>
    <meta name="description" content="@yield('meta_description', 'Cinema Culture - Sinema ve film kültürü platformu')">
    @yield('meta')
    @php
        $serverAuth = [
            'loggedIn' => auth()->check(),
            'user' => auth()->check() ? [
                'id' => auth()->id(),
                'name' => auth()->user()->name,
                'role' => auth()->user()->role?->value ?? 'izleyici',
            ] : null,
        ];
    @endphp
    <script>
        window.SERVER_AUTH = @json($serverAuth);
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-background text-text antialiased">

<!-- Multilingual Top Bar -->
<div class="bg-gray-950/95 border-b border-gray-800/80 py-2 px-4 text-xs">
    <div class="max-w-7xl mx-auto flex items-center justify-between gap-4 flex-wrap">
        <div class="flex items-center gap-2 text-gray-400">
            <svg class="w-4 h-4 text-primary shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="2" y1="12" x2="22" y2="12"></line>
                <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
            </svg>
            <span class="font-medium text-gray-300">Film & Yorum Dili:</span>
        </div>

        <div class="flex items-center gap-1.5 flex-wrap" translate="no">
            @foreach([
                'tr' => 'Türkçe',
                'en' => 'English',
                'fr' => 'Français',
                'de' => 'Deutsch',
                'es' => 'Español',
                'it' => 'Italiano',
                'ja' => '日本語',
            ] as $code => $label)
                <button
                    type="button"
                    data-lang-btn="{{ $code }}"
                    onclick="window.setSiteLanguage('{{ $code }}')"
                    class="lang-switch-btn px-2.5 py-1 rounded-md border border-gray-800 bg-gray-900 text-gray-300 hover:border-primary/60 hover:text-white transition-all cursor-pointer font-medium"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <div class="flex items-center gap-3 ml-auto">
            @include('partials.global-search')
            @auth
                <a href="{{ route('feed') }}" class="hidden sm:inline-flex items-center bg-gray-900 border border-gray-700 hover:border-primary/60 text-gray-200 px-3 py-1.5 rounded-lg font-medium">📰 Akış</a>
            @endauth
            @include('partials.notification-bell')
        </div>

        <!-- Hidden Google Translate engine synced via JS -->
        <div id="google_translate_element" class="hidden" aria-hidden="true"></div>
    </div>
</div>

@yield('content')

@include('auth.modals')

@include('partials.media-lightbox')

<script type="text/javascript">
function googleTranslateElementInit() {
    if (window.google && window.google.translate) {
        new google.translate.TranslateElement({
            pageLanguage: 'tr',
            includedLanguages: 'tr,en,fr,de,es,it,ja,ko,ru,ar',
            autoDisplay: false
        }, 'google_translate_element');
    }
}
</script>
<script type="text/javascript" src="https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit" async defer></script>

@stack('scripts')

</body>
</html>
