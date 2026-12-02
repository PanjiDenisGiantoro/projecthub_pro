{{--
    Kuota paket: rentang user (masih termasuk paket), batas project & storage.
    Diambil dari kolom paket (Superadmin → Paket: Min/Max User, Max Project, Storage),
    jadi paket custom (mis. Enterprise) ikut tampil sesuai pengaturannya.
    Pakai: @include('billing._quota', ['package' => $package, 'compact' => false])
--}}
@php
    $quotaIcons = [
        'users'    => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
        'projects' => 'M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V7z',
        'storage'  => 'M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4',
    ];
@endphp
<div class="grid grid-cols-3 gap-1.5 {{ ($compact ?? false) ? '' : 'mt-3' }}">
    @foreach($package->quotaItems() as $q)
        <div class="rounded-lg bg-gray-50 border border-gray-100 px-2 py-1.5 text-center" title="{{ $q['label'] }}: {{ $q['value'] }}">
            <svg class="w-3.5 h-3.5 mx-auto text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $quotaIcons[$q['key']] }}"/></svg>
            <p class="text-[10px] uppercase tracking-wide text-gray-400 mt-0.5">{{ $q['label'] }}</p>
            <p class="text-xs font-semibold text-gray-800 leading-tight whitespace-nowrap">{{ $q['short'] }}</p>
        </div>
    @endforeach
</div>
