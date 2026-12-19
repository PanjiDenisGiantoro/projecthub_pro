@extends('layouts.app')
@section('title', 'Work Activity — Tickets')
@section('page-title', 'Work Activity')

@section('content')
@php
    // Tampilan sama dengan tab Ticket di project (projects/partials/tickets-content), lintas project.
    // Buat/edit/detail tiket dilakukan di halaman project-nya (?ticket= membuka modal detail).
    $priorityMeta = [
        'critical' => ['label' => 'Critical', 'dot' => 'bg-red-500',    'badge' => 'bg-red-50 text-red-700 dark:bg-red-950/60 dark:text-red-400'],
        'high'     => ['label' => 'High',     'dot' => 'bg-orange-500', 'badge' => 'bg-orange-50 text-orange-700 dark:bg-orange-950/60 dark:text-orange-400'],
        'medium'   => ['label' => 'Medium',   'dot' => 'bg-blue-500',   'badge' => 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-400'],
        'low'      => ['label' => 'Low',      'dot' => 'bg-slate-400',  'badge' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'],
    ];
    $typeMeta = [
        'bug'         => ['label' => 'Bug',         'badge' => 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-400'],
        'issue'       => ['label' => 'Issue',       'badge' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400'],
        'enhancement' => ['label' => 'Enhancement', 'badge' => 'bg-purple-50 text-purple-700 dark:bg-purple-950/60 dark:text-purple-400'],
        'security'    => ['label' => 'Security',    'badge' => 'bg-red-50 text-red-700 dark:bg-red-950/60 dark:text-red-400'],
        'performance' => ['label' => 'Performance', 'badge' => 'bg-teal-50 text-teal-700 dark:bg-teal-950/60 dark:text-teal-400'],
    ];
    $statusMeta = [
        'open'           => ['label' => 'Open',           'dot' => 'bg-sky-500',     'badge' => 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300'],
        'assigned'       => ['label' => 'Assigned',       'dot' => 'bg-indigo-500',  'badge' => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300'],
        'in_progress'    => ['label' => 'In Progress',    'dot' => 'bg-amber-500',   'badge' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'],
        'pending_review' => ['label' => 'Pending Review', 'dot' => 'bg-purple-500',  'badge' => 'bg-purple-50 text-purple-700 dark:bg-purple-950/60 dark:text-purple-300'],
        'resolved'       => ['label' => 'Resolved',       'dot' => 'bg-emerald-500', 'badge' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'],
        'closed'         => ['label' => 'Closed',         'dot' => 'bg-gray-400',    'badge' => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'],
        'reopened'       => ['label' => 'Reopened',       'dot' => 'bg-rose-500',    'badge' => 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300'],
    ];
    $errorCategories = [
        'frontend' => 'Frontend / UI', 'backend' => 'Backend / Server', 'database' => 'Database / Storage', 'api' => 'API / Integration',
        'infrastructure' => 'Infrastructure / Cloud', 'integration' => 'Third-party Integration', 'configuration' => 'System Configuration', 'other' => 'Other',
    ];
    $hasFilters = collect(request()->only(['status', 'priority', 'type', 'project', 'created_by', 'search']))->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
    $ticketUrl = fn ($t) => $t->project ? route('projects.tab', [$t->project, 'tickets']) . '?ticket=' . $t->id : '#';
    $icons = [
        'status'   => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        'priority' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
        'type'     => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z',
        'project'  => 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z',
        'creator'  => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
    ];
@endphp
<div class="py-4 space-y-6">
    <div class="-mb-2">
        @include('partials.work-activity-tabs')
    </div>

    {{-- ── 1. KPI ── --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <a href="{{ route('tickets.all') }}" class="bg-white dark:bg-gray-850 rounded-2xl p-4.5 flex items-center gap-3.5 hover:bg-gray-50/80 dark:hover:bg-gray-800/80 transition group">
            <div class="w-12 h-12 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform text-slate-600 dark:text-slate-300">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 0 1 0 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 0 1 0-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375Z" /></svg>
            </div>
            <div class="min-w-0">
                <span class="text-[11px] font-bold tracking-wider text-gray-400 uppercase block truncate">Total Tickets</span>
                <span class="text-2xl font-bold text-gray-900 dark:text-white leading-none mt-1 block">{{ $ticketStats['total'] }}</span>
            </div>
        </a>
        <a href="{{ request()->fullUrlWithQuery(['status' => 'open', 'page' => null]) }}" class="bg-white dark:bg-gray-850 rounded-2xl p-4.5 flex items-center gap-3.5 hover:bg-gray-50/80 dark:hover:bg-gray-800/80 transition group">
            <div class="w-12 h-12 rounded-xl bg-amber-50 dark:bg-amber-950/50 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform text-amber-600 dark:text-amber-400">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
            </div>
            <div class="min-w-0">
                <span class="text-[11px] font-bold tracking-wider text-gray-400 uppercase block truncate">Active Tickets</span>
                <span class="text-2xl font-bold text-amber-600 dark:text-amber-400 leading-none mt-1 block">{{ $ticketStats['open'] }}</span>
            </div>
        </a>
        <a href="{{ request()->fullUrlWithQuery(['status' => 'resolved', 'page' => null]) }}" class="bg-white dark:bg-gray-850 rounded-2xl p-4.5 flex items-center gap-3.5 hover:bg-gray-50/80 dark:hover:bg-gray-800/80 transition group">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform text-emerald-600 dark:text-emerald-400">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
            </div>
            <div class="min-w-0">
                <span class="text-[11px] font-bold tracking-wider text-gray-400 uppercase block truncate">Resolved</span>
                <span class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 leading-none mt-1 block">{{ $ticketStats['resolved'] }}</span>
            </div>
        </a>
        <div class="bg-white dark:bg-gray-850 rounded-2xl p-4.5 flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-xl bg-rose-50 dark:bg-rose-950/50 flex items-center justify-center shrink-0 text-rose-600 dark:text-rose-400">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" /></svg>
            </div>
            <div class="min-w-0">
                <span class="text-[11px] font-bold tracking-wider text-gray-400 uppercase block truncate">SLA Breach</span>
                <span class="text-2xl font-bold text-rose-600 dark:text-rose-400 leading-none mt-1 block">{{ $ticketStats['breached'] }}</span>
            </div>
        </div>
    </div>

    {{-- ── 2. Main card ── --}}
    <div class="bg-white dark:bg-gray-850 rounded-2xl">
        <div class="px-6 py-4.5 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between flex-wrap gap-4 rounded-t-2xl">
            <div>
                <h2 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['priority'] }}" /></svg>
                    </span>
                    <span>Tickets & Issues</span>
                    <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400">{{ $tickets->total() }}</span>
                </h2>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Issues, bugs, and technical problems reported across all projects</p>
            </div>
        </div>

        {{-- Filter toolbar --}}
        <div class="relative z-30 p-4 sm:px-6 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-900/30">
            <div class="flex flex-wrap items-center gap-2.5">
                <form method="GET" class="relative flex-1 min-w-[220px] max-w-xs">
                    @foreach(request()->except(['search', 'page']) as $k => $v)
                        @if(is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
                    @endforeach
                    <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search ticket title..."
                        class="w-full pl-9.5 pr-4 py-2 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl text-xs sm:text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition shadow-2xs">
                </form>
                @include('tasks.partials.filter-dropdown', [
                    'key' => 'project', 'label' => 'Project', 'allLabel' => 'All Projects', 'icon' => $icons['project'],
                    'options' => $projects->pluck('name', 'slug')->all(), 'width' => 'w-64', 'searchable' => true,
                ])
                @include('tasks.partials.filter-dropdown', [
                    'key' => 'status', 'label' => 'Status', 'allLabel' => 'All Status', 'icon' => $icons['status'],
                    'options' => collect($statusMeta)->map(fn ($m) => $m['label'])->all(), 'width' => 'w-52',
                ])
                @include('tasks.partials.filter-dropdown', [
                    'key' => 'priority', 'label' => 'Priority', 'allLabel' => 'All Priority', 'icon' => $icons['priority'],
                    'options' => collect($priorityMeta)->map(fn ($m) => $m['label'])->all(), 'width' => 'w-44',
                ])
                @include('tasks.partials.filter-dropdown', [
                    'key' => 'type', 'label' => 'Type', 'allLabel' => 'All Types', 'icon' => $icons['type'],
                    'options' => collect($typeMeta)->map(fn ($m) => $m['label'])->all(), 'width' => 'w-44',
                ])
                @if($creators->isNotEmpty())
                    @include('tasks.partials.filter-dropdown', [
                        'key' => 'created_by', 'label' => 'Reporter', 'allLabel' => 'All Reporters', 'icon' => $icons['creator'],
                        'options' => $creators->pluck('name', 'id')->all(), 'width' => 'w-56', 'searchable' => true,
                    ])
                @endif
                @if($hasFilters)
                    <a href="{{ route('tickets.all') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-rose-600 hover:text-rose-700 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        <span>Reset Filter</span>
                    </a>
                @endif
            </div>
        </div>

        {{-- Tickets table --}}
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-800 text-left">
                <thead class="bg-gray-50/70 dark:bg-gray-800/40 text-[11px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-6 py-3.5">Ticket / Issue</th>
                        <th class="px-4 py-3.5">Project / Milestone</th>
                        <th class="px-4 py-3.5">Priority</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5">Resolution Target (SLA)</th>
                        <th class="px-4 py-3.5">Assignee</th>
                        <th class="px-4 py-3.5">Created</th>
                        <th class="px-6 py-3.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 bg-white dark:bg-gray-850">
                    @forelse($tickets as $ticket)
                        @php
                            $pm = $priorityMeta[$ticket->priority ?? 'medium'] ?? $priorityMeta['medium'];
                            $tm = $typeMeta[$ticket->type ?? 'bug'] ?? $typeMeta['bug'];
                            $sm = $statusMeta[$ticket->status ?? 'open'] ?? $statusMeta['open'];
                            $assignedUsers = $ticket->assignees->isNotEmpty() ? $ticket->assignees : ($ticket->assignee ? collect([$ticket->assignee]) : collect());
                            $url = $ticketUrl($ticket);
                        @endphp
                        <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40 transition group cursor-pointer" onclick="window.location.href='{{ $url }}'">
                            <td class="px-6 py-3.5 max-w-md">
                                <div class="flex items-start gap-2.5">
                                    <div class="pt-0.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold uppercase tracking-wider {{ $tm['badge'] }}">{{ $tm['label'] }}</span>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-xs font-mono text-gray-400">#{{ $ticket->id }}</span>
                                            <a href="{{ $url }}" class="text-xs sm:text-sm font-semibold text-gray-900 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400 transition truncate block">{{ $ticket->title }}</a>
                                        </div>
                                        @if($ticket->description)
                                            <p class="text-xs text-gray-400 dark:text-gray-500 truncate mt-0.5">{{ \Illuminate\Support\Str::limit(strip_tags($ticket->description), 80) }}</p>
                                        @endif
                                        <div class="flex items-center gap-2 mt-1 flex-wrap">
                                            @if($ticket->error_category)
                                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-gray-500 font-medium">{{ $errorCategories[$ticket->error_category] ?? ucfirst($ticket->error_category) }}</span>
                                            @endif
                                            @if($ticket->attachments_count)
                                                <span class="inline-flex items-center gap-0.5 text-[10px] text-gray-400">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" /></svg>
                                                    {{ $ticket->attachments_count }}
                                                </span>
                                            @endif
                                            @if($ticket->comments_count)
                                                <span class="inline-flex items-center gap-0.5 text-[10px] text-gray-400">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg>
                                                    {{ $ticket->comments_count }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="block text-xs font-semibold text-gray-700 dark:text-gray-200 max-w-[170px] truncate">{{ $ticket->project?->name ?? '—' }}</span>
                                @if($ticket->milestone)
                                    <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-lg text-[11px] font-medium bg-blue-50/70 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300">
                                        <svg class="w-3 h-3 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21v-4m0 0V5a2 2 0 0 1 2-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 0 0-2 2Zm9-13.5V9" /></svg>
                                        <span class="max-w-[130px] truncate" title="{{ $ticket->milestone->title }}">{{ $ticket->milestone->title }}</span>
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold {{ $pm['badge'] }}"><span class="w-1.5 h-1.5 rounded-full {{ $pm['dot'] }}"></span>{{ $pm['label'] }}</span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold {{ $sm['badge'] }}"><span class="w-1.5 h-1.5 rounded-full {{ $sm['dot'] }}"></span>{{ $sm['label'] }}</span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @php $slaSt = $ticket->slaState(); $slaMeta = \App\Models\BugTicket::SLA_STATES[$slaSt]; @endphp
                                @if($ticket->sla_due_at)
                                    <div class="flex flex-col gap-1" title="Resolve by {{ $ticket->sla_due_at->format('d M Y H:i') }}">
                                        <span class="text-xs font-semibold text-gray-700 dark:text-gray-200 flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                            {{ $ticket->sla_due_at->format('d M, H:i') }}
                                        </span>
                                        <span class="inline-flex w-fit items-center px-2 py-0.5 rounded text-[10px] font-bold {{ $slaMeta['badge'] }}">
                                            {{ $slaMeta['label'] }}@if(in_array($slaSt, ['on_track', 'at_risk'])) · {{ $ticket->sla_due_at->diffForHumans(['parts' => 1, 'short' => true]) }}@endif
                                        </span>
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    @if($assignedUsers->isNotEmpty())
                                        <div class="flex -space-x-1.5 overflow-hidden shrink-0">
                                            @foreach($assignedUsers->take(3) as $u)
                                                @if($u->avatar)
                                                    <img src="{{ Storage::url($u->avatar) }}" alt="{{ $u->name }}" title="{{ $u->name }}" class="w-6 h-6 rounded-full object-cover ring-2 ring-white dark:ring-gray-800">
                                                @else
                                                    <div class="w-6 h-6 rounded-full text-white flex items-center justify-center text-[10px] font-bold ring-2 ring-white dark:ring-gray-800" style="background-color: {{ $u->avatarColor() }};" title="{{ $u->name }}">{{ $u->initials() }}</div>
                                                @endif
                                            @endforeach
                                            @if($assignedUsers->count() > 3)
                                                <div class="w-6 h-6 rounded-full bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 flex items-center justify-center text-[9px] font-bold ring-2 ring-white dark:ring-gray-800">+{{ $assignedUsers->count() - 3 }}</div>
                                            @endif
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        @if($assignedUsers->isNotEmpty())
                                            <span class="text-xs font-medium text-gray-800 dark:text-gray-200 block truncate max-w-[130px]" title="{{ $assignedUsers->pluck('name')->implode(', ') }}">
                                                {{ $assignedUsers->first()->name }}{{ $assignedUsers->count() > 1 ? ' +' . ($assignedUsers->count() - 1) : '' }}
                                            </span>
                                        @else
                                            <span class="text-xs text-gray-400 italic block">Unassigned</span>
                                        @endif
                                        @if($ticket->reporter)
                                            <span class="text-[10px] text-gray-400 block truncate">By: {{ $ticket->reporter->name }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-xs text-gray-500 dark:text-gray-400">{{ $ticket->created_at->format('d M Y') }}</td>
                            <td class="px-6 py-3.5 text-right whitespace-nowrap">
                                <a href="{{ $url }}" title="View ticket details" onclick="event.stopPropagation()"
                                   class="inline-flex items-center justify-center w-8 h-8 rounded-xl text-gray-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-950/50 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-16 text-center">
                                <div class="w-12 h-12 rounded-2xl bg-blue-50 dark:bg-blue-950/60 text-blue-500 flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                </div>
                                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-200 mb-1">{{ $hasFilters ? 'No tickets match the filters' : 'No tickets reported yet' }}</h3>
                                <p class="text-xs text-gray-400 max-w-md mx-auto">Tickets are reported from a project's Tickets tab.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between gap-4 flex-wrap">
            <span class="text-xs text-gray-500 dark:text-gray-400">
                @if($tickets->total() > 0)
                    Showing {{ $tickets->firstItem() }} - {{ $tickets->lastItem() }} of {{ $tickets->total() }} tickets
                @endif
            </span>
            <div class="flex items-center gap-3 flex-wrap">
                <x-per-page />
                @if($tickets->hasPages())
                    {{ $tickets->links() }}
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
