@extends('layouts.app')
@section('title', 'Work Activity — Tasks')
@section('page-title', 'Work Activity')

@section('content')
@php
    $taskStoreUrls = $projects->mapWithKeys(fn ($p) => [$p->id => route('tasks.store', $p)]);
    $taskUrls = $kanbanTasks->filter(fn ($t) => $t->project)
        ->mapWithKeys(fn ($t) => [$t->id => route('projects.tab', [$t->project, 'tasks']) . '?task=' . $t->id]);

    $hasFilters = request()->hasAny(['status', 'bucket', 'priority', 'assignee', 'project', 'created_by'])
        && collect(request()->only(['status', 'bucket', 'priority', 'assignee', 'project', 'created_by']))->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();

    $icons = [
        'status'   => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
        'project'  => 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z',
        'assignee' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
        'priority' => 'M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6H9.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9',
        'creator'  => 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z',
    ];
@endphp
<div class="py-4 space-y-4"
     x-data="{ view: localStorage.getItem('tasksAllView') || 'list', showAddTask: false, addTaskProject: '' }"
     x-init="$watch('view', v => localStorage.setItem('tasksAllView', v))">
    @include('partials.work-activity-tabs', ['headerStats' => [
        ['label' => 'Total Tasks', 'value' => $totalTasks, 'dot' => 'bg-blue-500'],
        ['label' => 'Completed This Week', 'value' => $completedThisWeek, 'dot' => 'bg-green-500'],
    ]])

    {{-- ── Toolbar: view switcher + filter (gaya sama dengan tab Tasks di project) ── --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pt-1">
        <div class="inline-flex items-center gap-1 bg-gray-100/90 dark:bg-gray-800 p-1 rounded-xl shrink-0 self-start">
            <button type="button" @click="view = 'board'"
                :class="view === 'board' ? 'bg-white dark:bg-gray-700 text-blue-600 dark:text-blue-400 shadow-xs font-bold' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800'"
                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs transition-all cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2H4V5zm0 4h16v10a1 1 0 01-1 1H5a1 1 0 01-1-1V9z" /></svg>
                Board
            </button>
            <button type="button" @click="view = 'list'"
                :class="view === 'list' ? 'bg-white dark:bg-gray-700 text-blue-600 dark:text-blue-400 shadow-xs font-bold' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800'"
                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs transition-all cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" /></svg>
                List
            </button>
        </div>

        <div class="flex items-center gap-2 flex-wrap lg:justify-end">
            @include('tasks.partials.filter-dropdown', [
                'key' => 'bucket', 'label' => 'Bucket', 'allLabel' => 'All Buckets', 'icon' => $icons['status'],
                'options' => $bucketNames->mapWithKeys(fn ($n) => [$n => $n])->all(),
                'width' => 'w-52', 'searchable' => true,
            ])
            @include('tasks.partials.filter-dropdown', [
                'key' => 'project', 'label' => 'Project', 'allLabel' => 'All Projects', 'icon' => $icons['project'],
                'options' => $projects->pluck('name', 'slug')->all() + $projects->pluck('name', 'id')->filter(fn ($n, $id) => (string) request('project') === (string) $id)->all(),
                'width' => 'w-64', 'searchable' => true,
            ])
            @include('tasks.partials.filter-dropdown', [
                'key' => 'assignee', 'label' => 'Assignee', 'allLabel' => 'All Assignees', 'icon' => $icons['assignee'],
                'options' => $assignees->pluck('name', 'id')->all(), 'width' => 'w-56', 'searchable' => true,
            ])
            @include('tasks.partials.filter-dropdown', [
                'key' => 'priority', 'label' => 'Priority', 'allLabel' => 'All', 'icon' => $icons['priority'],
                'options' => ['urgent' => 'Urgent', 'high' => 'High', 'medium' => 'Medium', 'low' => 'Low'],
                'width' => 'w-40',
            ])
            @if($creators->isNotEmpty())
                @include('tasks.partials.filter-dropdown', [
                    'key' => 'created_by', 'label' => 'Created by', 'allLabel' => 'All Creators', 'icon' => $icons['creator'],
                    'options' => $creators->pluck('name', 'id')->all(), 'width' => 'w-56', 'searchable' => true,
                ])
            @endif

            @if($hasFilters)
                <a href="{{ route('tasks.all') }}"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-gray-500 hover:text-red-500 transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    Clear filters
                </a>
            @endif

            @if($projects->isNotEmpty())
                <button type="button" @click="showAddTask = true; addTaskProject = '{{ $projects->first()->id }}'"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-2xs transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                    Add Task
                </button>
            @endif
        </div>
    </div>

    @if($kanbanTruncated)
        <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2">
            Showing the {{ $kanbanTasks->count() }} most recent tasks matching the filters. Use the filters above to narrow down and see other tasks.
        </p>
    @endif

    {{-- ============================================================
         BOARD VIEW — kolom = bucket (board column), kartu sama dengan board project
         ============================================================ --}}
    @php
        // Grup "Tanpa bucket" hanya muncul kalau ada task yang belum masuk bucket mana pun.
        $groups = $bucketGroups->values();
        if ($noBucketTasks->isNotEmpty()) {
            $groups->push(['key' => '__none', 'column' => null, 'label' => 'No bucket', 'columns_by_project' => collect(), 'tasks' => $noBucketTasks]);
        }
    @endphp
    <div x-show="view === 'board'" x-cloak class="w-full max-w-full min-w-0">
        <div class="flex gap-5 overflow-x-auto pb-6 pt-1 items-start w-full max-w-full min-w-0">
            @foreach($groups as $group)
                @php $col = $group['column']; $slug = strtolower($col->slug ?? ''); @endphp
                <div class="w-80 shrink-0 flex flex-col space-y-3">
                    <div class="flex items-center gap-2 px-1 min-w-0">
                        @if(!$col || (in_array($slug, ['todo', 'to_do', 'backlog']) && $col->color === 'slate'))
                            <svg class="w-4 h-4 text-slate-700 dark:text-slate-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
                            <h3 class="font-extrabold text-xs uppercase tracking-wider text-slate-900 dark:text-slate-100 truncate">{{ $group['label'] }}</h3>
                            <span class="kanban-count text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 px-2 py-0.5 rounded-full shadow-2xs" data-bucket="{{ $group['key'] }}">{{ $group['tasks']->count() }}</span>
                        @else
                            <span class="inline-flex items-center gap-1.5 {{ \App\Support\BoardColumnPalette::pill($col->color) }} text-white font-bold text-xs uppercase tracking-wider px-3 py-1 rounded-full shadow-2xs truncate">
                                {!! $col->renderIcon('w-3.5 h-3.5 text-white shrink-0') !!}
                                <span class="truncate">{{ $group['label'] }}</span>
                                <span class="kanban-count bg-white/25 text-white text-[10.5px] px-1.5 rounded-full font-bold" data-bucket="{{ $group['key'] }}">{{ $group['tasks']->count() }}</span>
                            </span>
                        @endif
                    </div>

                    <div class="kanban-col min-h-[160px] pb-3 rounded-2xl transition"
                         data-bucket="{{ $group['key'] }}" data-bucket-label="{{ $group['label'] }}"
                         data-columns='@json($group['columns_by_project'])'
                         @if($group['key'] !== '__none')
                         ondragover="event.preventDefault(); this.classList.add('ring-2','ring-blue-400','ring-inset','bg-blue-50/40')"
                         ondragleave="this.classList.remove('ring-2','ring-blue-400','ring-inset','bg-blue-50/40')"
                         ondrop="handleDrop(event)"
                         @endif>
                        @forelse($group['tasks'] as $task)
                            <div class="kanban-item" draggable="true"
                                 data-task-id="{{ $task->id }}" data-bucket="{{ $group['key'] }}"
                                 data-project-id="{{ $task->project_id }}" data-project-name="{{ $task->project?->name }}"
                                 data-move-url="{{ $task->project ? route('tasks.move', [$task->project, $task]) : '' }}"
                                 ondragstart="handleDragStart(event)" ondragend="handleDragEnd(event)">
                                @include('sprints._kanban_card', ['task' => $task, 'col' => $task->boardColumn, 'showProject' => true])
                            </div>
                        @empty
                            <div class="kanban-empty py-8 text-center text-xs text-gray-400 border border-dashed border-gray-200 dark:border-gray-700 rounded-2xl">No tasks</div>
                        @endforelse
                    </div>
                </div>
            @endforeach
            @if($groups->isEmpty())
                <p class="w-full py-10 text-center text-sm text-gray-400">No buckets yet. Create buckets from a project's Tasks tab.</p>
            @endif
        </div>
        <div id="kanban-toast" class="fixed bottom-4 right-4 bg-gray-800 text-white text-sm px-4 py-2.5 rounded-lg shadow-lg hidden transition-all z-50"></div>
    </div>

    {{-- ============================================================
         LIST VIEW — grup = bucket, baris sama dengan list project
         ============================================================ --}}
    <div x-show="view === 'list'" x-cloak class="w-full max-w-full min-w-0">
        <div class="bg-white dark:bg-gray-850 rounded-2xl p-6 space-y-6 overflow-x-auto">
            <div class="min-w-[860px] space-y-6">
                <div class="grid grid-cols-12 gap-2 text-[12px] font-bold text-gray-400 dark:text-gray-500 pb-3 border-b border-gray-100 dark:border-gray-800 px-3 items-center">
                    <div class="col-span-4">Name</div>
                    <div class="col-span-1">Priority</div>
                    <div class="col-span-1">Assignee</div>
                    <div class="col-span-2">Labels</div>
                    <div class="col-span-2">Due Date</div>
                    <div class="col-span-1">Checklists</div>
                    <div class="col-span-1 text-right">Details</div>
                </div>

                @foreach($groups as $group)
                    @php $col = $group['column']; $slug = strtolower($col->slug ?? ''); $total = $group['tasks']->count(); @endphp
                    <div class="space-y-2" x-data="{ open: true, limit: 20 }">
                        <div class="flex items-center gap-2.5 cursor-pointer pt-1" @click="open = !open">
                            <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="open ? '' : '-rotate-90'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" /></svg>
                            @if(!$col || (in_array($slug, ['todo', 'to_do', 'backlog']) && $col->color === 'slate'))
                                <span class="inline-flex items-center gap-1.5 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 font-bold px-3 py-0.5 rounded-full text-xs shadow-2xs">
                                    <svg class="w-3.5 h-3.5 text-gray-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
                                    <span>{{ $group['label'] }}</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 {{ \App\Support\BoardColumnPalette::pill($col->color) }} text-white font-bold px-3 py-0.5 rounded-full text-xs shadow-2xs">
                                    {!! $col->renderIcon('w-3 h-3 text-white shrink-0') !!}
                                    <span>{{ $group['label'] }}</span>
                                </span>
                            @endif
                            <span class="text-xs text-gray-400 font-semibold">{{ $total }}</span>
                        </div>

                        <div x-show="open" class="space-y-1 pt-1">
                            @forelse($group['tasks'] as $task)
                                <div x-show="{{ $loop->index }} < limit" @if($loop->index >= 20) x-cloak @endif>
                                    @include('projects.partials._list_task_row', ['task' => $task, 'showProject' => true])
                                </div>
                            @empty
                                <p class="px-3 py-2 text-xs text-gray-300 dark:text-gray-600">No tasks</p>
                            @endforelse

                            @if($total > 20)
                                <div x-show="limit < {{ $total }}" class="px-3 pt-1">
                                    <button type="button" @click="limit += 20"
                                        class="w-full py-2 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-800/70 hover:bg-gray-100 dark:hover:bg-gray-750 text-xs font-semibold text-gray-600 dark:text-gray-300 transition cursor-pointer"
                                        x-text="`Load more (${Math.max(0, {{ $total }} - limit)} remaining)`"></button>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach

                @if($kanbanTasks->isEmpty())
                    <p class="py-6 text-center text-sm text-gray-400">{{ $hasFilters ? 'No tasks match the filters.' : 'No tasks yet.' }}</p>
                @endif
            </div>
        </div>
    </div>

    {{-- ===== SUMMARY CARDS ===== --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        {{-- Sprint progress --}}
        <div class="bg-white dark:bg-gray-850 rounded-2xl border border-slate-200/80 dark:border-gray-700/80 p-5">
            @if($nearestSprint)
                <div class="flex items-center justify-between gap-2 mb-2">
                    <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider truncate">Progress {{ $nearestSprint->name }}</p>
                    <span class="text-xs font-bold text-blue-600 shrink-0">{{ $nearestSprint->progress_percent }}%</span>
                </div>
                <div class="w-full bg-slate-100 dark:bg-gray-800 rounded-full h-2 overflow-hidden mb-2.5">
                    <div class="h-2 rounded-full bg-blue-500" style="width: {{ $nearestSprint->progress_percent }}%"></div>
                </div>
                <div class="flex items-center justify-between text-xs text-slate-500">
                    <span>{{ $nearestSprint->tasks_done }} of {{ $nearestSprint->tasks_total }} tasks done</span>
                    @if($nearestSprint->days_left !== null)
                        <span class="{{ $nearestSprint->days_left < 0 ? 'text-red-500 font-semibold' : '' }}">{{ $nearestSprint->days_left > 0 ? $nearestSprint->days_left.' days left' : ($nearestSprint->days_left === 0 ? 'Ends today' : 'Past due') }}</span>
                    @endif
                </div>
            @else
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Active Sprint</p>
                <p class="text-sm text-slate-400">No active sprint right now.</p>
            @endif
        </div>

        {{-- Team workload --}}
        <div class="bg-white dark:bg-gray-850 rounded-2xl border border-slate-200/80 dark:border-gray-700/80 p-5 flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Total Team Workload</p>
                <p class="text-2xl font-extrabold text-slate-900 dark:text-white">{{ $activePicCount }} <span class="text-sm font-medium text-slate-400">active PIC</span></p>
                <p class="text-xs text-slate-500 mt-1">Average {{ $avgTasksPerPic }} tasks / person</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-teal-50 dark:bg-teal-900/30 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
        </div>

        {{-- Next milestone --}}
        <div class="bg-white dark:bg-gray-850 rounded-2xl border border-slate-200/80 dark:border-gray-700/80 p-5 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Next Milestone</p>
                @if($nextMilestone)
                    <p class="text-sm font-bold text-slate-900 dark:text-white truncate">{{ $nextMilestone->title }}</p>
                    <p class="text-xs text-slate-500 mt-1 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        Target: {{ $nextMilestone->due_date->format('d M Y') }}
                    </p>
                @else
                    <p class="text-sm text-slate-400">No upcoming milestones.</p>
                @endif
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 dark:bg-amber-900/30 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3v18h18M7 15l4-4 3 3 5-6"/></svg>
            </div>
        </div>
    </div>

    {{-- ===== ADD TASK MODAL ===== --}}
    @if($projects->isNotEmpty())
    <div x-show="showAddTask" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(15,23,42,0.5)"
         @keydown.escape.window="showAddTask=false">
        <div @click.outside="showAddTask=false" x-show="showAddTask"
             x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             class="bg-white rounded-xl shadow-xl w-full max-w-md">
            <form method="POST" :action="@js($taskStoreUrls)[addTaskProject]" class="p-5">
                @csrf
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-semibold text-gray-800">Add New Task</h3>
                    <button type="button" @click="showAddTask=false" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Project</label>
                        <select x-model="addTaskProject" class="w-full text-sm border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                            @foreach($projects as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Task Title</label>
                        <input type="text" name="title" required maxlength="255"
                               class="w-full text-sm border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                               placeholder="e.g. Fix the submit button">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div x-data="{ open: false, picked: [] }" class="relative">
                            <label class="block text-xs font-medium text-gray-500 mb-1">Assignee <span class="text-gray-400 font-normal">(can be more than one)</span></label>
                            <button type="button" @click="open = !open"
                                    class="w-full text-left text-sm border border-gray-300 rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 truncate">
                                <span x-show="picked.length === 0" class="text-gray-400">Unassigned</span>
                                <span x-show="picked.length > 0" x-text="picked.map(p => p.name).join(', ')"></span>
                            </button>
                            <div x-show="open" @click.outside="open = false" x-cloak
                                 class="absolute z-20 left-0 right-0 mt-1 max-h-52 overflow-y-auto bg-white border border-gray-200 rounded-lg shadow-lg py-1">
                                @foreach($companyUsers as $a)
                                    <label class="flex items-center gap-2 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50 cursor-pointer">
                                        <input type="checkbox" name="member_ids[]" value="{{ $a->id }}" class="rounded border-gray-300 text-blue-600"
                                               @change="$event.target.checked ? picked.push({ id: {{ $a->id }}, name: @js($a->name) }) : picked = picked.filter(p => p.id !== {{ $a->id }})">
                                        {{ $a->name }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Priority</label>
                            <select name="priority" class="w-full text-sm border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Due Date</label>
                        <input type="date" name="due_date"
                               class="w-full text-sm border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 mt-5">
                    <button type="button" @click="showAddTask=false" class="text-sm font-medium text-gray-500 hover:text-gray-700 px-3 py-2">Cancel</button>
                    <button type="submit" class="text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-lg">Save Task</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>

@push('scripts')
<script>
(function() {
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const TASK_URLS = @json($taskUrls);
    let dragging = null;

    // Kartu & baris (partial dari halaman project) memanggil openTask(id):
    // di sini buka task di halaman project-nya.
    window.openTask = function(id) {
        if (TASK_URLS[id]) window.location.href = TASK_URLS[id];
    };

    const clearHighlight = () => document.querySelectorAll('.kanban-col')
        .forEach(c => c.classList.remove('ring-2', 'ring-blue-400', 'ring-inset', 'bg-blue-50/40'));

    window.handleDragStart = function(e) {
        dragging = e.currentTarget;
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', dragging.dataset.taskId);
        setTimeout(() => dragging && dragging.classList.add('opacity-40'), 0);
    };

    window.handleDragEnd = function() {
        if (dragging) dragging.classList.remove('opacity-40');
        dragging = null;
        clearHighlight();
    };

    window.handleDrop = function(e) {
        e.preventDefault();
        const col = e.currentTarget;
        clearHighlight();

        const item = dragging || document.querySelector(`.kanban-item[data-task-id="${e.dataTransfer.getData('text/plain')}"]`);
        if (!item || item.dataset.bucket === col.dataset.bucket || !item.dataset.moveUrl) return;

        // Bucket tujuan = bucket bernama sama di project task ini.
        const columns = JSON.parse(col.dataset.columns || '{}');
        const targetColumnId = columns[item.dataset.projectId];
        if (!targetColumnId) {
            showToast(`✕ Project "${item.dataset.projectName}" doesn't have a "${col.dataset.bucketLabel}" bucket`, true);
            return;
        }
        moveItem(item, col, targetColumnId);
    };

    function refreshColumns() {
        document.querySelectorAll('.kanban-col').forEach(c => {
            const count = c.querySelectorAll('.kanban-item').length;
            document.querySelectorAll(`.kanban-count[data-bucket="${c.dataset.bucket}"]`).forEach(b => b.textContent = count);
            const empty = c.querySelector('.kanban-empty');
            if (count === 0 && !empty) {
                c.insertAdjacentHTML('beforeend', '<div class="kanban-empty py-8 text-center text-xs text-gray-400 border border-dashed border-gray-200 dark:border-gray-700 rounded-2xl">No tasks</div>');
            } else if (count > 0 && empty) {
                empty.remove();
            }
        });
    }

    function moveItem(item, col, targetColumnId) {
        const oldCol = item.parentElement;
        const oldBucket = item.dataset.bucket;
        col.prepend(item);
        item.dataset.bucket = col.dataset.bucket;
        refreshColumns();

        // Endpoint yang sama dengan drag & drop di board project.
        fetch(item.dataset.moveUrl, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify({ board_column_id: targetColumnId })
        })
        .then(r => { if (!r.ok) throw new Error(); return r; })
        .then(() => showToast('✓ Moved to ' + col.dataset.bucketLabel))
        .catch(() => {
            // Gagal: kembalikan kartu ke bucket asal.
            oldCol.prepend(item);
            item.dataset.bucket = oldBucket;
            refreshColumns();
            showToast('✕ Failed to move task', true);
        });
    }

    function showToast(msg, err = false) {
        const t = document.getElementById('kanban-toast');
        if (!t) return;
        t.textContent = msg;
        t.className = `fixed bottom-4 right-4 text-white text-sm px-4 py-2.5 rounded-lg shadow-lg z-50 transition-all ${err ? 'bg-red-600' : 'bg-gray-800'}`;
        t.classList.remove('hidden');
        setTimeout(() => t.classList.add('hidden'), 3000);
    }
})();
</script>
@endpush
@endsection
