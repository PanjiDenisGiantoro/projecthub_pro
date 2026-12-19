{{--
    Dropdown filter bergaya toolbar tab Tasks di project (pill "Label: Nilai ▾").
    Filter diterapkan lewat query string (link biasa), jadi tetap jalan tanpa JS tambahan.

    Param: $key (query param), $label, $options (value => label), $allLabel, $icon (path SVG),
           $width (opsional, class lebar menu), $searchable (opsional, tampilkan kotak cari).
--}}
@php
    $current = (string) request($key, '');
    $currentLabel = $current !== '' ? ($options[$current] ?? null) : null;
    $width = $width ?? 'w-52';
@endphp
<div class="relative" x-data="{ open: false, q: '' }">
    <button type="button" @click="open = !open" @click.away="open = false"
        class="inline-flex items-center gap-1.5 px-3 py-1.5 border rounded-xl text-xs font-medium shadow-2xs transition {{ $currentLabel ? 'bg-blue-50/60 border-blue-300 text-blue-700 dark:bg-blue-950/40 dark:border-blue-700 dark:text-blue-300' : 'bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-750 border-gray-200/90 dark:border-gray-700 text-gray-700 dark:text-gray-300' }}">
        <svg class="w-3.5 h-3.5 {{ $currentLabel ? 'text-blue-600' : 'text-gray-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}" />
        </svg>
        <span>{{ $label }}: <strong class="font-semibold">{{ $currentLabel ?? 'All' }}</strong></span>
        <svg class="w-3 h-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
    </button>
    <div x-show="open" x-cloak
        class="absolute left-0 sm:left-auto sm:right-0 top-full mt-1.5 {{ $width }} bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-lg p-1.5 z-40">
        @if(!empty($searchable) && count($options) > 8)
            <input type="text" x-model="q" placeholder="Search..."
                class="w-full mb-1 px-2.5 py-1.5 text-xs rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
        @endif
        <div class="max-h-64 overflow-y-auto space-y-0.5">
            <a href="{{ request()->fullUrlWithQuery([$key => null, 'page' => null]) }}"
                class="block px-2.5 py-1.5 rounded-lg text-xs hover:bg-gray-50 dark:hover:bg-gray-700 {{ $current === '' ? 'text-blue-600 font-bold' : 'text-gray-700 dark:text-gray-200' }}">{{ $allLabel }}</a>
            @foreach($options as $value => $text)
                <a href="{{ request()->fullUrlWithQuery([$key => $value, 'page' => null]) }}"
                    x-show="!q || @js(mb_strtolower($text)).includes(q.toLowerCase())"
                    class="block px-2.5 py-1.5 rounded-lg text-xs truncate hover:bg-gray-50 dark:hover:bg-gray-700 {{ $current === (string) $value ? 'text-blue-600 font-bold' : 'text-gray-700 dark:text-gray-200' }}">{{ $text }}</a>
            @endforeach
        </div>
    </div>
</div>
