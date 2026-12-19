@extends('layouts.app')
@section('title', 'Work Activity — Sprints')
@section('page-title', 'Work Activity')

@section('content')
@php
    // Tampilan sama dengan tab Sprint di project (projects/partials/sprints-content),
    // tapi lintas project & read-only: kelola sprint (edit/assign/hapus) tetap dari halaman project.
    $totalSprints = $sprints->count();
    $activeSprints = $sprints->whereIn('status', ['active', 'in_progress'])->count();
    $completedSprints = $sprints->where('status', 'completed')->count();
    $totalSprintTasks = $sprints->sum(fn ($s) => $s->tasks->count());
    $atRiskSprints = $sprints->filter(fn ($s) => $s->status === 'at_risk' || ($s->end_date && $s->end_date->isPast() && $s->status !== 'completed'))->count();

    $sprintMinDate = now()->startOfMonth();
    $sprintMaxDate = now()->addMonths(2)->endOfMonth();
    foreach ($sprints as $s) {
        if ($s->start_date && $s->start_date->lt($sprintMinDate)) $sprintMinDate = $s->start_date->copy()->startOfMonth();
        if ($s->end_date && $s->end_date->gt($sprintMaxDate)) $sprintMaxDate = $s->end_date->copy()->endOfMonth();
    }
    $totalSprintRoadmapDays = max(1, $sprintMinDate->diffInDays($sprintMaxDate));

    $hasFilters = collect(request()->only(['status', 'priority', 'project', 'created_by']))->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
    $sprintUrl = fn ($s) => $s->project ? route('sprints.show', [$s->project, $s]) : '#';
    $icons = [
        'status'   => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
        'project'  => 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z',
        'priority' => 'M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6H9.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9',
        'creator'  => 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z',
    ];
@endphp
<div class="py-4 space-y-6"
     x-data="{
        view: localStorage.getItem('sprintsAllView') || 'card_roadmap',
        q: '',
        open: {},
        match(text) { return !this.q || text.includes(this.q.toLowerCase()); },
        toggle(id) { this.open[id] = !this.open[id]; },
        setAll(v) { document.querySelectorAll('[data-sprint-row]').forEach(el => this.open[el.dataset.sprintRow] = v); },
     }"
     x-init="$watch('view', v => localStorage.setItem('sprintsAllView', v))">
    <div class="-mb-2">
        @include('partials.work-activity-tabs')
    </div>

    {{-- ── 1. KPI ── --}}
    <div class="bg-white dark:bg-gray-850 rounded-2xl grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-gray-100 dark:divide-gray-800">
        <div class="p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-extrabold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Total Sprints</span>
                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
            </div>
            <p class="text-3xl font-black text-gray-900 dark:text-white leading-none my-2.5">{{ $totalSprints }}</p>
            <div class="flex items-center gap-1.5 text-xs font-semibold">
                <span class="text-emerald-600 dark:text-emerald-400">{{ $sprints->pluck('project_id')->unique()->count() }} projects</span>
                <span class="text-gray-300 dark:text-gray-600">·</span>
                <span class="text-gray-400 dark:text-gray-500 font-normal">{{ $totalSprintTasks }} tasks</span>
            </div>
        </div>
        <div class="p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-extrabold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Active Now</span>
                <div class="w-4 h-4 rounded-full border-2 border-amber-500 flex items-center justify-start overflow-hidden"><div class="w-2 h-4 bg-amber-500"></div></div>
            </div>
            <p class="text-3xl font-black text-gray-900 dark:text-white leading-none my-2.5">{{ $activeSprints }}</p>
            <div class="flex items-center gap-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" /></svg>
                <span>{{ $totalSprints > 0 ? round($activeSprints / $totalSprints * 100) : 0 }}% active tracking</span>
            </div>
        </div>
        <div class="p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-extrabold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Completed</span>
                <svg class="w-4 h-4 text-emerald-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
            </div>
            <p class="text-3xl font-black text-gray-900 dark:text-white leading-none my-2.5">{{ $completedSprints }}</p>
            <div class="flex items-center gap-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                <span>{{ $totalSprints > 0 ? round($completedSprints / $totalSprints * 100) : 0 }}% delivered</span>
            </div>
        </div>
        <div class="p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-extrabold text-gray-500 dark:text-gray-400 uppercase tracking-wider">At Risk / Issues</span>
                <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
            </div>
            <p class="text-3xl font-black text-rose-600 dark:text-rose-400 leading-none my-2.5">{{ $atRiskSprints }}</p>
            <div class="flex items-center gap-1 text-xs font-semibold {{ $atRiskSprints > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                <span>{{ $atRiskSprints > 0 ? 'Needs review' : 'On track / healthy' }}</span>
            </div>
        </div>
    </div>

    {{-- ── 2. Control & filter bar ── --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="inline-flex p-1 bg-gray-100 dark:bg-gray-800 rounded-xl border border-gray-200/60 dark:border-gray-750 self-start">
            <button type="button" @click="view = 'card_roadmap'"
                :class="view === 'card_roadmap' ? 'bg-white dark:bg-gray-700 text-blue-600 dark:text-blue-400 shadow-xs font-bold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 font-medium'"
                class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg text-xs transition cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                <span>Card & Roadmap</span>
            </button>
            <button type="button" @click="view = 'table_view'"
                :class="view === 'table_view' ? 'bg-white dark:bg-gray-700 text-blue-600 dark:text-blue-400 shadow-xs font-bold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 font-medium'"
                class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg text-xs transition cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" /></svg>
                <span>Sprint Table</span>
            </button>
        </div>

        <div class="flex items-center gap-2 flex-wrap lg:justify-end">
            <div class="relative min-w-[190px]">
                <input type="text" x-model="q" placeholder="Search sprints..."
                    class="w-full pl-8 pr-3.5 py-1.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-medium text-slate-800 dark:text-slate-200 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition shadow-2xs">
                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
            </div>
            @include('tasks.partials.filter-dropdown', [
                'key' => 'project', 'label' => 'Project', 'allLabel' => 'All Projects', 'icon' => $icons['project'],
                'options' => $projects->pluck('name', 'slug')->all(), 'width' => 'w-64', 'searchable' => true,
            ])
            @include('tasks.partials.filter-dropdown', [
                'key' => 'status', 'label' => 'Status', 'allLabel' => 'All Status', 'icon' => $icons['status'],
                'options' => ['planning' => 'Planning', 'active' => 'In Progress', 'completed' => 'Completed', 'at_risk' => 'At Risk'], 'width' => 'w-44',
            ])
            @include('tasks.partials.filter-dropdown', [
                'key' => 'priority', 'label' => 'Priority', 'allLabel' => 'All', 'icon' => $icons['priority'],
                'options' => collect(\App\Models\Sprint::priorityOptions())->map(fn ($o) => $o['label'])->all(), 'width' => 'w-44',
            ])
            @if($creators->isNotEmpty())
                @include('tasks.partials.filter-dropdown', [
                    'key' => 'created_by', 'label' => 'Created by', 'allLabel' => 'All Creators', 'icon' => $icons['creator'],
                    'options' => $creators->pluck('name', 'id')->all(), 'width' => 'w-56', 'searchable' => true,
                ])
            @endif
            @if($hasFilters)
                <a href="{{ route('sprints.all') }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-gray-500 hover:text-red-500 transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    Clear filters
                </a>
            @endif
        </div>
    </div>

    @if($sprintsTruncated)
        <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2">
            Showing the {{ $sprints->count() }} most recent sprints. Use the filters to narrow down.
        </p>
    @endif

    @if($sprints->isEmpty())
        <div class="bg-white dark:bg-gray-850 rounded-3xl p-8 sm:p-12 text-center space-y-4">
            <div class="w-16 h-16 mx-auto rounded-3xl bg-indigo-50 dark:bg-indigo-950/60 border-2 border-indigo-200/70 flex items-center justify-center text-indigo-600">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
            </div>
            <h3 class="text-lg font-black text-gray-900 dark:text-white">{{ $hasFilters ? 'No sprints match the filters' : 'No sprints yet' }}</h3>
            <p class="text-xs text-gray-500">Sprints are created from a project's Sprint tab.</p>
        </div>
    @else

    {{-- ── 3. Card & roadmap ── --}}
    <div x-show="view === 'card_roadmap'" x-cloak class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <div class="xl:col-span-6 space-y-4">
            @foreach($sprints as $sprint)
                @php
                    $spPct = $sprint->taskProgressPercent();
                    $spDaysLeft = $sprint->workingDaysRemaining();
                    $statusStyle = $sprint->statusStyle();
                    $priorityStyle = $sprint->priorityStyle();
                @endphp
                <div class="bg-white dark:bg-gray-850 rounded-2xl p-5 transition-all group"
                     x-show="match(@js(mb_strtolower($sprint->name . ' ' . $sprint->code . ' ' . $sprint->project?->name)))">
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-extrabold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-400 border border-indigo-200/50 font-mono">{{ $sprint->code ?? ('SP-' . $sprint->id) }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $statusStyle['pill'] }}">
                                <span class="inline-block w-1.5 h-1.5 rounded-full {{ $statusStyle['dot'] }} mr-1"></span>{{ $sprint->statusLabel() }}
                            </span>
                            @if($sprint->priority)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $priorityStyle['pill'] }}">{{ $sprint->priorityLabel() }}</span>
                            @endif
                            @if($sprint->milestone)
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200/50 truncate max-w-[140px]">{{ $sprint->milestone->title }}</span>
                            @endif
                        </div>
                        <a href="{{ $sprintUrl($sprint) }}" class="shrink-0 inline-flex items-center gap-1 text-[11px] font-semibold text-blue-600 hover:text-blue-800 px-2 py-1 rounded-lg hover:bg-blue-50 transition">
                            Open
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                        </a>
                    </div>

                    <div class="mb-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-blue-500 truncate mb-0.5">{{ $sprint->project?->name }}</p>
                        <a href="{{ $sprintUrl($sprint) }}" class="text-sm font-bold text-gray-900 dark:text-white hover:text-blue-600 transition-colors">{{ $sprint->name }}</a>
                        @if($sprint->goal)
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 line-clamp-2 leading-relaxed">{{ $sprint->goal }}</p>
                        @endif
                    </div>

                    <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400 py-2 border-t border-b border-gray-100 dark:border-gray-800 mb-3">
                        <div class="flex items-center gap-2">
                            @if($sprint->lead)
                                <div class="w-6 h-6 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-black flex items-center justify-center shrink-0">{{ strtoupper(substr($sprint->lead->name, 0, 2)) }}</div>
                                <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $sprint->lead->name }}</span>
                            @else
                                <span class="text-gray-400 italic">No Lead</span>
                            @endif
                        </div>
                        <div class="text-right">
                            <span class="font-medium text-gray-800 dark:text-gray-200">
                                {{ $sprint->start_date ? $sprint->start_date->format('d M') : '—' }} → {{ $sprint->end_date ? $sprint->end_date->format('d M Y') : '—' }}
                            </span>
                            @if($spDaysLeft !== null)
                                <span class="block text-[10px] {{ $sprint->isOverdue() ? 'text-rose-500 font-bold' : 'text-gray-400' }}">
                                    {{ $sprint->isOverdue() ? abs($spDaysLeft) . ' days overdue' : $spDaysLeft . ' days left' }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-gray-700 dark:text-gray-300">Sprint Progress</span>
                                <span class="text-[10px] px-1.5 rounded bg-purple-50 dark:bg-purple-950/60 text-purple-700 dark:text-purple-400 font-bold">{{ $sprint->tasks->count() }} tasks</span>
                            </div>
                            <span class="font-black text-indigo-600 dark:text-indigo-400">{{ $spPct }}%</span>
                        </div>
                        <div class="w-full bg-gray-100 dark:bg-gray-800 rounded-full h-2 overflow-hidden">
                            <div class="h-2 rounded-full bg-gradient-to-r from-indigo-600 to-purple-600" style="width: {{ min(100, $spPct) }}%"></div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Roadmap --}}
        <div class="xl:col-span-6 bg-white dark:bg-gray-850 rounded-2xl p-5 overflow-hidden">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100 dark:border-gray-750">
                <div>
                    <h4 class="text-sm font-bold text-gray-900 dark:text-white">Sprint Execution Roadmap</h4>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Timeline and iterations schedule across projects</p>
                </div>
                <span class="text-[11px] font-semibold px-2.5 py-1 bg-gray-100 dark:bg-gray-800 rounded-lg text-gray-600 dark:text-gray-300">{{ $sprintMinDate->format('M Y') }} – {{ $sprintMaxDate->format('M Y') }}</span>
            </div>
            @php
                $rmPct = fn ($date) => round(max(0, min(100, $sprintMinDate->diffInDays($date) / $totalSprintRoadmapDays * 100)), 2);
                $rmMonths = [];
                $rmCursor = $sprintMinDate->copy()->startOfMonth();
                while ($rmCursor->lte($sprintMaxDate)) {
                    $rmMonths[] = ['label' => $rmCursor->format('M Y'), 'left' => $rmPct($rmCursor), 'width' => $rmPct($rmCursor->copy()->endOfMonth()) - $rmPct($rmCursor)];
                    $rmCursor->addMonthNoOverflow();
                }
                $rmToday = now()->between($sprintMinDate, $sprintMaxDate) ? $rmPct(now()) : null;
                $rmGroups = collect([
                    'active'    => ['label' => 'In Progress', 'dot' => 'bg-indigo-500', 'bar' => 'bg-gradient-to-r from-indigo-600 to-purple-600', 'text' => 'text-indigo-700 dark:text-indigo-300'],
                    'planned'   => ['label' => 'Planned', 'dot' => 'bg-slate-400', 'bar' => 'bg-slate-500 dark:bg-slate-600', 'text' => 'text-slate-600 dark:text-slate-300'],
                    'completed' => ['label' => 'Completed', 'dot' => 'bg-emerald-500', 'bar' => 'bg-emerald-600', 'text' => 'text-emerald-700 dark:text-emerald-300'],
                ])->map(function ($g, $key) use ($sprints) {
                    $g['sprints'] = $sprints
                        ->filter(fn ($s) => match ($key) {
                            'active' => in_array($s->status, ['active', 'in_progress', 'at_risk'], true),
                            'completed' => $s->status === 'completed',
                            default => ! in_array($s->status, ['active', 'in_progress', 'at_risk', 'completed'], true),
                        })
                        ->sortBy(fn ($s) => $s->start_date?->timestamp ?? PHP_INT_MAX)->values();
                    return $g;
                })->filter(fn ($g) => $g['sprints']->isNotEmpty());
                $rmGridLines = function () use ($rmMonths, $rmToday) {
                    $html = '';
                    foreach (array_slice($rmMonths, 1) as $m) {
                        $html .= '<div class="absolute inset-y-0 border-l border-dashed border-gray-200 dark:border-gray-700" style="left:' . $m['left'] . '%"></div>';
                    }
                    if ($rmToday !== null) {
                        $html .= '<div class="absolute inset-y-0 w-px bg-rose-400/80 z-10" style="left:' . $rmToday . '%"></div>';
                    }
                    return $html;
                };
            @endphp
            <div class="overflow-x-auto -mx-1 px-1">
                <div class="min-w-[550px]">
                    <div class="relative h-7 border-b border-gray-200 dark:border-gray-700 text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                        @foreach($rmMonths as $m)
                            <div class="absolute inset-y-0 flex items-center justify-center border-l border-gray-100 dark:border-gray-800 first:border-l-0 truncate" style="left: {{ $m['left'] }}%; width: {{ $m['width'] }}%">{{ $m['label'] }}</div>
                        @endforeach
                        @if($rmToday !== null)
                            <span class="absolute -bottom-px -translate-x-1/2 px-1.5 py-px rounded bg-rose-500 text-white text-[9px] font-bold normal-case tracking-normal z-10" style="left: {{ $rmToday }}%">Today</span>
                        @endif
                    </div>

                    @foreach($rmGroups as $group)
                        <div class="flex items-center gap-2 mt-4 mb-2">
                            <span class="w-2 h-2 rounded-full {{ $group['dot'] }}"></span>
                            <span class="text-[11px] font-bold uppercase tracking-wider {{ $group['text'] }}">{{ $group['label'] }}</span>
                            <span class="text-[10px] font-semibold px-1.5 rounded bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400">{{ $group['sprints']->count() }}</span>
                            <span class="flex-1 h-px bg-gray-100 dark:bg-gray-800"></span>
                        </div>
                        <div class="rounded-xl border border-gray-100 dark:border-gray-750 divide-y divide-gray-100 dark:divide-gray-800 overflow-hidden">
                            @foreach($group['sprints'] as $sprint)
                                @php
                                    $hasDates = $sprint->start_date && $sprint->end_date;
                                    $spPct = $sprint->taskProgressPercent();
                                    if ($hasDates) {
                                        $leftPercent = $rmPct($sprint->start_date);
                                        $widthPercent = max(3, $rmPct($sprint->end_date->copy()->addDay()) - $leftPercent);
                                        $leftPercent = min($leftPercent, 100 - $widthPercent);
                                    }
                                @endphp
                                <div class="px-3 py-2.5 bg-white dark:bg-gray-850 hover:bg-gray-50/70 dark:hover:bg-gray-800/40 transition"
                                     x-show="match(@js(mb_strtolower($sprint->name . ' ' . $sprint->code . ' ' . $sprint->project?->name)))">
                                    <div class="flex items-center justify-between gap-3 mb-1.5 text-xs">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <span class="shrink-0 px-1.5 py-px rounded text-[10px] font-extrabold font-mono bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400">{{ $sprint->code ?? ('SP-' . $sprint->id) }}</span>
                                            <a href="{{ $sprintUrl($sprint) }}" class="font-bold text-gray-800 dark:text-gray-200 hover:text-indigo-600 truncate" title="{{ $sprint->name }}">{{ $sprint->name }}</a>
                                            <span class="shrink-0 text-[10px] text-gray-400 truncate">· {{ $sprint->project?->name }}</span>
                                        </div>
                                        @if($hasDates)
                                            <span class="shrink-0 text-[10px] font-semibold text-gray-500 dark:text-gray-400 tabular-nums">{{ $sprint->start_date->format('d M') }} – {{ $sprint->end_date->format('d M Y') }}</span>
                                        @else
                                            <span class="shrink-0 text-[10px] font-semibold text-amber-600">Dates not set</span>
                                        @endif
                                    </div>
                                    <div class="relative h-6 rounded-lg bg-gray-50 dark:bg-gray-800/60">
                                        {!! $rmGridLines() !!}
                                        @if($hasDates)
                                            <div class="absolute inset-y-0.5 overflow-hidden shadow-2xs rounded-md {{ $group['bar'] }}" style="left: {{ $leftPercent }}%; width: {{ $widthPercent }}%"
                                                 title="{{ $sprint->name }}: {{ $spPct }}% done">
                                                <div class="absolute inset-y-0 left-0 bg-white/25" style="width: {{ min(100, $spPct) }}%"></div>
                                                <div class="relative h-full flex items-center px-2 text-[10px] font-bold text-white"><span class="truncate">{{ $spPct }}%</span></div>
                                            </div>
                                        @else
                                            <div class="absolute inset-0.5 flex items-center justify-center rounded-md border border-dashed border-amber-300 bg-amber-50/80 dark:bg-amber-950/30 text-[10px] font-semibold text-amber-700 z-20">Not scheduled yet</div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- ── 4. Sprint table (expand ke task) ── --}}
    <div x-show="view === 'table_view'" x-cloak class="bg-white dark:bg-gray-850 rounded-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-750 flex items-center justify-between gap-3">
            <div>
                <h4 class="text-sm font-bold text-gray-900 dark:text-white">Sprint Iteration Directory</h4>
                <p class="text-xs text-gray-500 dark:text-gray-400">All planned, active, and completed iterations &rarr; Expand to view tasks</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" @click="setAll(true)" class="px-3 py-1 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 text-gray-700 dark:text-gray-300 text-xs font-semibold rounded-lg transition">Expand All</button>
                <button type="button" @click="setAll(false)" class="px-3 py-1 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 text-gray-700 dark:text-gray-300 text-xs font-semibold rounded-lg transition">Collapse All</button>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-800 text-xs">
                <thead class="bg-gray-50/75 dark:bg-gray-800/60 font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                    <tr>
                        <th class="px-6 py-3.5 text-left min-w-[300px]">Sprint Name</th>
                        <th class="px-4 py-3.5 text-left">Project</th>
                        <th class="px-4 py-3.5 text-left">Parent Milestone</th>
                        <th class="px-4 py-3.5 text-left">Status</th>
                        <th class="px-4 py-3.5 text-left">Progress</th>
                        <th class="px-4 py-3.5 text-left">Timeline</th>
                        <th class="px-4 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                @foreach($sprints as $sprint)
                    @php
                        $spPct = $sprint->taskProgressPercent();
                        $statusStyle = $sprint->statusStyle();
                        $priorityStyle = $sprint->priorityStyle();
                    @endphp
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 font-medium border-b border-gray-100 dark:border-gray-800"
                           data-sprint-row="{{ $sprint->id }}"
                           x-show="match(@js(mb_strtolower($sprint->name . ' ' . $sprint->code . ' ' . $sprint->project?->name)))">
                        <tr class="bg-indigo-50/20 dark:bg-indigo-950/10 hover:bg-indigo-50/40 transition">
                            <td class="px-6 py-3.5">
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="toggle({{ $sprint->id }})" class="p-1 text-gray-500 hover:text-indigo-600 rounded transition">
                                        <svg class="w-4 h-4 transform transition-transform" :class="open[{{ $sprint->id }}] ? 'rotate-90 text-indigo-600' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                                    </button>
                                    <span class="shrink-0 whitespace-nowrap px-2 py-0.5 rounded text-[10px] font-extrabold bg-indigo-100 dark:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 font-mono">{{ $sprint->code ?? ('SP-' . $sprint->id) }}</span>
                                    <a href="{{ $sprintUrl($sprint) }}" class="font-bold text-gray-900 dark:text-white hover:text-blue-600 transition">{{ $sprint->name }}</a>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-gray-600 dark:text-gray-300 whitespace-nowrap">{{ $sprint->project?->name ?? '—' }}</td>
                            <td class="px-4 py-3.5">
                                @if($sprint->milestone)
                                    <span class="px-2 py-0.5 rounded-md text-[10px] bg-blue-50 text-blue-700 font-semibold">{{ $sprint->milestone->title }}</span>
                                @else
                                    <span class="text-gray-400 italic">None</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5"><span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap {{ $statusStyle['pill'] }}">{{ $sprint->statusLabel() }}</span></td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-2 min-w-[90px]">
                                    <div class="flex-1 bg-gray-200 dark:bg-gray-700 rounded-full h-1.5 overflow-hidden"><div class="h-1.5 rounded-full bg-indigo-600" style="width: {{ $spPct }}%"></div></div>
                                    <span class="font-bold text-indigo-600">{{ $spPct }}%</span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-gray-600 dark:text-gray-300 whitespace-nowrap">{{ $sprint->start_date ? $sprint->start_date->format('d M') : '—' }} → {{ $sprint->end_date ? $sprint->end_date->format('d M Y') : '—' }}</td>
                            <td class="px-4 py-3.5 text-right">
                                <a href="{{ $sprintUrl($sprint) }}" class="inline-flex items-center gap-1 text-[11px] font-semibold text-blue-600 hover:text-blue-800 bg-blue-50 hover:bg-blue-100 px-2.5 py-1 rounded-lg transition">
                                    Detail <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                                </a>
                            </td>
                        </tr>
                        @foreach($sprint->tasks as $t)
                            <tr x-show="open[{{ $sprint->id }}]" x-cloak class="hover:bg-gray-50 dark:hover:bg-gray-800/40 transition cursor-pointer"
                                onclick="window.location.href='{{ $sprint->project ? route('projects.tab', [$sprint->project, 'tasks']) . '?task=' . $t->id : '#' }}'">
                                <td class="px-6 py-2 pl-14 text-gray-600 dark:text-gray-400">
                                    <div class="flex items-center gap-2"><span class="text-indigo-400">&lfloor;</span><span class="font-medium text-gray-800 dark:text-gray-200 hover:text-blue-600">{{ $t->title }}</span></div>
                                </td>
                                <td class="px-4 py-2"></td>
                                <td class="px-4 py-2 text-[10px] text-gray-500">{{ $sprint->milestone?->title ?? '—' }}</td>
                                <td class="px-4 py-2"><span class="text-[10px] px-2 py-0.5 rounded font-bold whitespace-nowrap {{ $t->isDone() ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">{{ $t->boardColumn?->name ?? ucfirst(str_replace('_', ' ', $t->status)) }}</span></td>
                                <td class="px-4 py-2 text-gray-400">{{ $t->isDone() ? '100%' : '0%' }}</td>
                                <td class="px-4 py-2 text-gray-400">{{ $t->due_date ? $t->due_date->format('d M') : '—' }}</td>
                                <td class="px-4 py-2 text-right font-semibold text-[11px] text-blue-600">Details &rarr;</td>
                            </tr>
                        @endforeach
                        @if($sprint->tasks->isEmpty())
                            <tr x-show="open[{{ $sprint->id }}]" x-cloak><td colspan="7" class="px-6 py-2 pl-14 text-xs text-gray-400 italic">No tasks assigned to this sprint yet.</td></tr>
                        @endif
                    </tbody>
                @endforeach
            </table>
        </div>
    </div>
    @endif
</div>
@endsection
