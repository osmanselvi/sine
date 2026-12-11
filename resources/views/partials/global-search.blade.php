<div class="relative" data-global-search-root>
    <form
        method="GET"
        action="{{ route('search.index') }}"
        role="search"
        aria-label="Sitede ara"
        class="flex items-center"
        data-global-search-form
    >
        <div class="relative">
            <svg class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input
                type="search"
                name="q"
                value="{{ request('q') }}"
                placeholder="Sitede ara: film, kişi, yazı..."
                aria-label="Sitede ara"
                aria-expanded="false"
                role="combobox"
                aria-controls="globalSearchSuggestions"
                autocomplete="off"
                data-global-search
                class="bg-gray-900 border border-gray-700 rounded-lg pl-8 pr-3 py-1.5 text-xs text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-primary w-44 sm:w-56"
            >
        </div>
        <button type="submit" class="ml-2 btn btn-sm btn-outline text-xs hidden sm:inline-flex">Ara</button>
    </form>
    <div
        id="globalSearchSuggestions"
        role="listbox"
        aria-label="Arama önerileri"
        class="hidden absolute right-0 top-full mt-2 w-80 max-w-[90vw] bg-card border border-gray-700 rounded-xl shadow-2xl z-50 overflow-hidden"
        data-global-search-dropdown
    ></div>
</div>
