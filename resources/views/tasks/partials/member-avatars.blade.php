{{--
    Avatar bertumpuk semua assignee/anggota task (maks 3 + "+N"), nama lengkap di tooltip.
    Pakai: @include('tasks.partials.member-avatars', ['members' => $collection, 'size' => 6, 'showNames' => false])
--}}
@php
    $members   = collect($members ?? [])->filter()->unique('id')->values();
    $px        = ($size ?? 6) === 5 ? 'w-5 h-5' : 'w-6 h-6';
    $allNames  = $members->pluck('name')->implode(', ');
@endphp
@if($members->isNotEmpty())
    <span class="inline-flex items-center gap-1.5 min-w-0" title="{{ $allNames }}">
        <span class="flex -space-x-1.5 shrink-0">
            @foreach($members->take(3) as $m)
                @if($m->avatar)
                    <img src="{{ Storage::url($m->avatar) }}" alt="{{ $m->name }}" title="{{ $m->name }}" loading="lazy"
                         class="{{ $px }} rounded-full object-cover ring-2 ring-white dark:ring-gray-800">
                @else
                    <span class="{{ $px }} rounded-full ring-2 ring-white dark:ring-gray-800 text-white flex items-center justify-center text-[10px] font-bold"
                          style="background-color: {{ $m->avatarColor() }};" title="{{ $m->name }}">{{ $m->initials() }}</span>
                @endif
            @endforeach
            @if($members->count() > 3)
                <span class="{{ $px }} rounded-full ring-2 ring-white dark:ring-gray-800 bg-gray-200 text-gray-600 flex items-center justify-center text-[10px] font-bold"
                      title="{{ $members->slice(3)->pluck('name')->implode(', ') }}">+{{ $members->count() - 3 }}</span>
            @endif
        </span>
        @if($showNames ?? false)
            <span class="text-gray-600 text-xs truncate">{{ $members->count() === 1 ? $members->first()->name : $members->first()->name . ' +' . ($members->count() - 1) }}</span>
        @endif
    </span>
@else
    <span class="text-gray-300 text-xs">—</span>
@endif
