@extends('layouts.app')
@section('title', 'Work Activity — Recurring')
@section('page-title', 'Work Activity')

@section('content')
@php
    $freqStyle = [
        'daily'    => ['label' => 'Daily',         'pill' => 'bg-sky-50 text-sky-700 border-sky-200/70 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-900/60'],
        'weekly'   => ['label' => 'Weekly',        'pill' => 'bg-indigo-50 text-indigo-700 border-indigo-200/70 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-900/60'],
        'biweekly' => ['label' => 'Every 2 weeks', 'pill' => 'bg-purple-50 text-purple-700 border-purple-200/70 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-900/60'],
        'monthly'  => ['label' => 'Monthly',       'pill' => 'bg-amber-50 text-amber-700 border-amber-200/70 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-900/60'],
    ];
    $days = [0 => 'Sun', 1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat'];
    $priorityCfg = [
        'critical' => ['class' => 'text-rose-600', 'label' => 'Critical'],
        'urgent'   => ['class' => 'text-rose-600', 'label' => 'Urgent'],
        'high'     => ['class' => 'text-amber-500', 'label' => 'High'],
        'medium'   => ['class' => 'text-blue-600', 'label' => 'Medium'],
        'low'      => ['class' => 'text-gray-400', 'label' => 'Low'],
    ];
    $hasFilters = collect(request()->only(['status', 'frequency', 'project', 'assignee', 'created_by', 'q']))->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
    $icons = [
        'status'    => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        'frequency' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15',
        'project'   => 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z',
        'assignee'  => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
        'creator'   => 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z',
    ];
@endphp
<div class="py-4 space-y-4">
    @include('partials.work-activity-tabs', ['headerStats' => [
        ['label' => 'Definitions', 'value' => $summary['total'], 'dot' => 'bg-blue-500'],
        ['label' => 'Active', 'value' => $summary['active'], 'dot' => 'bg-green-500'],
        ['label' => 'Tasks Generated', 'value' => $summary['generated'], 'dot' => 'bg-purple-500'],
    ]])

    {{-- ── Toolbar: cari + filter (gaya sama dengan /tasks) ── --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pt-1">
        <form method="GET" class="relative w-full lg:w-72 shrink-0">
            @foreach(request()->except(['q', 'page']) as $k => $v)
                @if(is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
            @endforeach
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search recurring tasks..."
                class="w-full pl-8 pr-3.5 py-1.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-medium text-slate-800 dark:text-slate-200 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition shadow-2xs">
            <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
        </form>

        <div class="flex items-center gap-2 flex-wrap lg:justify-end">
            @include('tasks.partials.filter-dropdown', [
                'key' => 'project', 'label' => 'Project', 'allLabel' => 'All Projects', 'icon' => $icons['project'],
                'options' => $projects->pluck('name', 'slug')->all(), 'width' => 'w-64', 'searchable' => true,
            ])
            @include('tasks.partials.filter-dropdown', [
                'key' => 'frequency', 'label' => 'Frequency', 'allLabel' => 'All', 'icon' => $icons['frequency'],
                'options' => collect($freqStyle)->map(fn ($f) => $f['label'])->all(), 'width' => 'w-44',
            ])
            @include('tasks.partials.filter-dropdown', [
                'key' => 'status', 'label' => 'Status', 'allLabel' => 'All', 'icon' => $icons['status'],
                'options' => ['active' => 'Active', 'inactive' => 'Inactive'], 'width' => 'w-40',
            ])
            @if($assignees->isNotEmpty())
                @include('tasks.partials.filter-dropdown', [
                    'key' => 'assignee', 'label' => 'Assignee', 'allLabel' => 'All Assignees', 'icon' => $icons['assignee'],
                    'options' => $assignees->pluck('name', 'id')->all(), 'width' => 'w-56', 'searchable' => true,
                ])
            @endif
            @if($creators->isNotEmpty())
                @include('tasks.partials.filter-dropdown', [
                    'key' => 'created_by', 'label' => 'Created by', 'allLabel' => 'All Creators', 'icon' => $icons['creator'],
                    'options' => $creators->pluck('name', 'id')->all(), 'width' => 'w-56', 'searchable' => true,
                ])
            @endif
            @if($hasFilters)
                <a href="{{ route('recurring.all') }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-gray-500 hover:text-red-500 transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    Clear filters
                </a>
            @endif
        </div>
    </div>

    {{-- ── List modern (grid seperti list task) ── --}}
    <div class="bg-white dark:bg-gray-850 rounded-2xl p-6 overflow-x-auto">
        <div class="min-w-[980px]">
            <div class="grid grid-cols-12 gap-3 text-[12px] font-bold text-gray-400 dark:text-gray-500 pb-3 border-b border-gray-100 dark:border-gray-800 px-3 items-center">
                <div class="col-span-3">Name</div>
                <div class="col-span-2">Schedule</div>
                <div class="col-span-1">Priority</div>
                <div class="col-span-2">Assignee</div>
                <div class="col-span-1">Status</div>
                <div class="col-span-1">Last Run</div>
                <div class="col-span-1 text-center">Tasks</div>
                <div class="col-span-1 text-right">Details</div>
            </div>

            <div class="pt-2 space-y-1">
                @forelse($definitions as $def)
                    @php
                        $f = $freqStyle[$def->frequency] ?? ['label' => ucfirst($def->frequency), 'pill' => 'bg-gray-50 text-gray-600 border-gray-200'];
                        $when = match ($def->frequency) {
                            'weekly', 'biweekly' => $def->day_of_week !== null ? 'every ' . ($days[(int) $def->day_of_week] ?? '') : null,
                            'monthly' => $def->day_of_month ? 'on day ' . $def->day_of_month : null,
                            default => null,
                        };
                        $pc = $priorityCfg[$def->priority] ?? $priorityCfg['medium'];
                        $manageUrl = $def->project ? route('recurring.index', $def->project) : null;
                    @endphp
                    <div class="grid grid-cols-12 gap-3 py-2.5 px-3 rounded-xl items-center group border border-transparent hover:bg-gray-50/90 dark:hover:bg-gray-800/60 hover:border-gray-100 dark:hover:border-gray-750 transition-all {{ $manageUrl ? 'cursor-pointer' : '' }}"
                         @if($manageUrl) onclick="window.location.href='{{ $manageUrl }}'" @endif>
                        {{-- Name + project --}}
                        <div class="col-span-3 flex items-center gap-2.5 min-w-0">
                            <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 {{ $def->is_active ? 'bg-blue-50 text-blue-600 dark:bg-blue-950/50' : 'bg-gray-100 text-gray-400 dark:bg-gray-800' }}">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icons['frequency'] }}" /></svg>
                            </span>
                            <span class="min-w-0 flex flex-col">
                                <span class="text-xs font-bold text-gray-800 dark:text-gray-100 group-hover:text-blue-600 truncate">{{ $def->title }}</span>
                                <span class="text-[10.5px] font-semibold text-gray-400 truncate">
                                    {{ $def->project->name ?? '—' }}@if($def->milestone) · {{ $def->milestone->title }}@endif
                                </span>
                            </span>
                        </div>

                        {{-- Schedule --}}
                        <div class="col-span-2 flex items-center gap-1.5 min-w-0">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[10.5px] font-bold {{ $f['pill'] }}">{{ $f['label'] }}</span>
                            @if($when)<span class="text-[11px] text-gray-500 truncate">{{ $when }}</span>@endif
                        </div>

                        {{-- Priority --}}
                        <div class="col-span-1 flex items-center gap-1.5 text-xs font-bold {{ $pc['class'] }}">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" /></svg>
                            <span class="truncate">{{ $pc['label'] }}</span>
                        </div>

                        {{-- Assignee --}}
                        <div class="col-span-2 flex items-center gap-2 min-w-0">
                            @if($def->assignee)
                                @include('tasks.partials.member-avatars', ['members' => collect([$def->assignee])])
                                <span class="text-xs text-gray-700 dark:text-gray-300 truncate">{{ $def->assignee->name }}</span>
                            @else
                                <span class="text-xs text-gray-300">—</span>
                            @endif
                        </div>

                        {{-- Status --}}
                        <div class="col-span-1">
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10.5px] font-bold {{ $def->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $def->is_active ? 'bg-emerald-500' : 'bg-gray-400' }}"></span>
                                {{ $def->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>

                        {{-- Last generated --}}
                        <div class="col-span-1 text-[11px] text-gray-500">
                            @if($def->last_generated_at)
                                <span title="{{ $def->last_generated_at->format('d M Y H:i') }}">{{ $def->last_generated_at->isToday() ? 'Today' : $def->last_generated_at->format('d M') }}</span>
                            @else
                                <span class="text-gray-300">—</span>
                            @endif
                        </div>

                        {{-- Tasks created --}}
                        <div class="col-span-1 text-center">
                            <span class="inline-flex items-center justify-center min-w-[28px] px-1.5 py-0.5 rounded-md text-[11px] font-bold {{ $def->tasks_count > 0 ? 'bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400' : 'text-gray-300' }}">{{ $def->tasks_count }}</span>
                        </div>

                        {{-- Created by + link --}}
                        <div class="col-span-1 flex items-center justify-end gap-2">
                            @if($def->creator)
                                <span class="text-[10.5px] text-gray-400 truncate hidden xl:inline" title="Created by {{ $def->creator->name }} · {{ $def->created_at?->format('d M Y') }}">{{ \Illuminate\Support\Str::of($def->creator->name)->explode(' ')->first() }}</span>
                            @endif
                            <svg class="w-4 h-4 text-gray-300 group-hover:text-gray-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                        </div>
                    </div>
                @empty
                    <div class="py-12 text-center">
                        <div class="w-12 h-12 mx-auto rounded-2xl bg-blue-50 dark:bg-blue-950/50 text-blue-600 flex items-center justify-center mb-3">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icons['frequency'] }}" /></svg>
                        </div>
                        <p class="text-sm font-semibold text-gray-600 dark:text-gray-300">{{ $hasFilters ? 'No recurring tasks match the filters.' : 'No recurring tasks yet.' }}</p>
                        <p class="text-xs text-gray-400 mt-1">Recurring tasks are set up from a project's Recurring tab.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <div class="pt-4 mt-2 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between gap-3 flex-wrap">
            <p class="text-xs text-gray-500">
                @if($definitions->total() > 0)
                    Showing {{ $definitions->firstItem() }} to {{ $definitions->lastItem() }} of {{ $definitions->total() }} results
                @endif
            </p>
            <div class="flex items-center gap-3 flex-wrap">
                <x-per-page />
                @if($definitions->hasPages())
                    {{ $definitions->links() }}
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
