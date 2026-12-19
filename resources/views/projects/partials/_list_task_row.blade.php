@php
    $allMembers = $task->members->isNotEmpty() ? $task->members : ($task->assignee ? collect([$task->assignee]) : collect());
    $isDone = $task->isMarkedDone();
    $overdue = !$isDone && $task->isOverdue();
    $days = $task->daysRemaining();

    if ($task->checklist_total_count !== null) {
        $totalCount = (int) $task->checklist_total_count;
        $doneCount = (int) ($task->checklist_done_count ?? 0);
    } elseif ($task->relationLoaded('checklists')) {
        $doneCount = $task->checklists->flatMap->items->where('is_done', true)->count();
        $totalCount = $task->checklists->flatMap->items->count();
    } else {
        $doneCount = 0;
        $totalCount = 0;
    }
    $pctChecklist = $totalCount > 0 ? round(($doneCount / $totalCount) * 100) : 0;

    $pListCfg = [
        'urgent' => ['class' => 'text-rose-600', 'label' => 'Urgent'],
        'critical' => ['class' => 'text-rose-600', 'label' => 'Urgent'],
        'high' => ['class' => 'text-amber-500', 'label' => 'High'],
        'medium' => ['class' => 'text-blue-600', 'label' => 'Normal'],
        'low' => ['class' => 'text-gray-400', 'label' => 'Low'],
    ];
    $plc = $pListCfg[$task->priority] ?? $pListCfg['medium'];

    $lblPalette = [
        'ux stages' => 'bg-rose-100/80 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300 font-bold text-[10.5px] uppercase tracking-wider',
        'research' => 'bg-amber-100/80 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 font-bold text-[10.5px] uppercase tracking-wider',
        'it frontend' => 'bg-sky-100/80 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300 font-bold text-[10.5px] uppercase tracking-wider',
        'core' => 'bg-purple-100/80 text-purple-800 dark:bg-purple-950/60 dark:text-purple-300 font-bold text-[10.5px] uppercase tracking-wider',
        'design system' => 'bg-purple-100/80 text-purple-800 dark:bg-purple-950/60 dark:text-purple-300 font-bold text-[10.5px] uppercase tracking-wider',
        'backend' => 'bg-emerald-100/80 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-bold text-[10.5px] uppercase tracking-wider',
        'api' => 'bg-amber-100/80 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 font-bold text-[10.5px] uppercase tracking-wider',
        'frontend' => 'bg-teal-100/80 text-teal-800 dark:bg-teal-950/60 dark:text-teal-300 font-bold text-[10.5px] uppercase tracking-wider',
        'qa' => 'bg-purple-100/80 text-purple-800 dark:bg-purple-950/60 dark:text-purple-300 font-bold text-[10.5px] uppercase tracking-wider',
        'performance' => 'bg-rose-100/80 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300 font-bold text-[10.5px] uppercase tracking-wider',
        'auth' => 'bg-amber-100/80 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 font-bold text-[10.5px] uppercase tracking-wider',
        'data' => 'bg-rose-100/80 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300 font-bold text-[10.5px] uppercase tracking-wider',
        'infra' => 'bg-purple-100/80 text-purple-800 dark:bg-purple-950/60 dark:text-purple-300 font-bold text-[10.5px] uppercase tracking-wider',
    ];
    $commentsCount = (int) ($task->comments_count ?? 0);
    $attachmentsCount = (int) ($task->attachments_count ?? 0);
@endphp
<div class="list-task-row grid grid-cols-12 gap-2 py-2.5 px-3 hover:bg-gray-50/90 dark:hover:bg-gray-800/60 rounded-xl transition-all items-center group cursor-pointer border border-transparent hover:border-gray-100 dark:hover:border-gray-750"
    data-task-id="{{ $task->id }}" data-priority="{{ $task->priority }}"
    data-assignee-ids="{{ $allMembers->pluck('id')->push($task->assigned_to)->filter()->unique()->join(',') }}"
    data-labels="{{ $task->labels->pluck('id')->join(',') }}"
    data-due="{{ $task->due_date ? $task->due_date->format('Y-m-d') : '' }}"
    data-is-done="{{ $isDone ? '1' : '0' }}"
    data-sprint-id="{{ $task->sprint_id ?? '' }}"
    data-milestone-id="{{ $task->milestone_id ?? '' }}"
    onclick="openTask({{ $task->id }})">
    {{-- 1. Name + Drag handle + Checkbox (col-span-4) --}}
    <div class="col-span-4 flex items-center gap-2.5 min-w-0 pr-2">
        @if(empty($showProject))
        <span
            class="list-drag-handle cursor-grab active:cursor-grabbing text-gray-300 group-hover:text-gray-500 p-0.5 shrink-0"
            onclick="event.stopPropagation()">
            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24">
                <path
                    d="M9 5a2 2 0 11-4 0 2 2 0 014 0zM9 12a2 2 0 11-4 0 2 2 0 014 0zM9 19a2 2 0 11-4 0 2 2 0 014 0zM19 5a2 2 0 11-4 0 2 2 0 014 0zM19 12a2 2 0 11-4 0 2 2 0 014 0zM19 19a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
        </span>
        @endif
        <span data-complete-btn
            class="w-4 h-4 rounded-full flex items-center justify-center transition-colors shrink-0 {{ $isDone ? 'bg-emerald-500 text-white' : 'border-2 border-gray-300 text-transparent' }}">
            <svg class="w-2.5 h-2.5 stroke-[3]" fill="none" stroke="currentColor"
                viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M5 13l4 4L19 7" />
            </svg>
        </span>
        @if(!empty($showProject))
            {{-- Halaman /tasks (lintas project): judul + nama project --}}
            <span class="min-w-0 flex flex-col">
                <span class="text-xs font-bold text-gray-800 dark:text-gray-100 group-hover:text-blue-600 truncate {{ $isDone ? 'line-through text-gray-400 dark:text-gray-500' : '' }}">{{ $task->title }}</span>
                @if($task->project)
                    <span class="text-[10.5px] font-semibold text-gray-400 truncate">{{ $task->project->name }}</span>
                @endif
            </span>
        @else
        <span
            class="text-xs font-bold text-gray-800 dark:text-gray-100 group-hover:text-blue-600 truncate {{ $isDone ? 'line-through text-gray-400 dark:text-gray-500' : '' }}">
            {{ $task->title }}
        </span>
        @endif
    </div>

    {{-- 2. Priority (col-span-1) --}}
    <div
        class="col-span-1 list-priority-container flex items-center gap-1.5 text-xs font-bold {{ $plc['class'] }}">
        <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 24 24">
            <path d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
        </svg>
        <span class="truncate">{{ $plc['label'] }}</span>
    </div>

    {{-- 3. Assignee (col-span-1) --}}
    <div class="col-span-1 list-assignee-container flex items-center">
        @include('tasks.partials.member-avatars', ['members' => $allMembers])
    </div>

    {{-- 4. Labels (col-span-2) --}}
    <div
        class="col-span-2 list-labels-container flex items-center gap-1.5 flex-wrap">
        @if($task->labels->isNotEmpty())
            @foreach($task->labels->take(2) as $lbl)
                @php
                    $lKey = strtolower(trim($lbl->name));
                    $lStyle = $lblPalette[$lKey] ?? null;
                    if (!$lStyle) {
                        $c = $lbl->colorClasses();
                        $lStyle = $c['bg'] . ' ' . $c['text'];
                    }
                @endphp
                <span
                    class="inline-flex items-center px-2 py-0.5 rounded-md text-[10.5px] font-bold {{ $lStyle }} truncate max-w-[120px]">
                    {{ $lbl->name }}
                </span>
            @endforeach
            @if($task->labels->count() > 2)
                <span
                    class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 shrink-0">
                    +{{ $task->labels->count() - 2 }}
                </span>
            @endif
        @else
            <span class="text-xs text-gray-300">—</span>
        @endif
    </div>

    {{-- 5. Due Date (col-span-2) --}}
    <div class="col-span-2 list-due-container flex items-center text-xs">
        @if($isDone)
            <span
                class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                <svg class="w-3 h-3 shrink-0 text-emerald-500" fill="none"
                    stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="2.5" d="M5 13l4 4L19 7" />
                </svg>
                Completed {{ $task->completed_at?->format('d M') ?? ($task->updated_at?->format('d M') ?? '') }}
            </span>
        @elseif($task->due_date)
            @if($overdue)
                <span
                    class="inline-flex items-center gap-1 text-[11px] font-bold text-red-600 dark:text-red-400">
                    <span class="w-1.5 h-1.5 rounded-full bg-red-500 shrink-0"></span>
                    {{ $task->due_date->format('d M') }} (Overdue)
                </span>
            @elseif($days !== null && $days <= 2)
                <span
                    class="inline-flex items-center gap-1 text-[11px] font-bold text-red-500 dark:text-red-400">
                    <span class="w-1.5 h-1.5 rounded-full bg-red-500 shrink-0"></span>
                    Due: {{ $task->due_date->format('d M') }}
                </span>
            @else
                <span
                    class="inline-flex items-center gap-1 text-[11px] font-medium text-gray-500 dark:text-gray-400">
                    <svg class="w-3 h-3 shrink-0 text-gray-400" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            stroke-width="2"
                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    {{ $task->due_date->format('d M') }}
                </span>
            @endif
        @else
            <span class="text-[11px] text-gray-300 dark:text-gray-600">—</span>
        @endif
    </div>

    {{-- 6. Checklists (col-span-1) --}}
    <div class="col-span-1 list-checklist-container flex items-center">
        @if($totalCount > 0)
            <span
                class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[11px] font-semibold {{ $pctChecklist === 100 ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400' : 'bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400' }}">
                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="2"
                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                </svg>
                <span>{{ $doneCount }}/{{ $totalCount }}</span>
            </span>
        @else
            <span class="text-[11px] text-gray-300 dark:text-gray-600">—</span>
        @endif
    </div>

    {{-- 7. Details (col-span-1: Comments, Attachments, Link Arrow) --}}
    <div
        class="col-span-1 list-details-container flex items-center justify-end gap-2 text-xs">
        <span
            class="inline-flex items-center gap-1 text-[11px] {{ $commentsCount > 0 ? 'text-gray-500 dark:text-gray-400 font-medium' : 'text-gray-300 dark:text-gray-600' }}"
            title="{{ $commentsCount }} comments">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor"
                viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                    stroke-width="2"
                    d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
            </svg>
            <span>{{ $commentsCount }}</span>
        </span>

        @if($attachmentsCount > 0)
            <span
                class="inline-flex items-center gap-1 text-[11px] text-gray-500 dark:text-gray-400 font-medium"
                title="{{ $attachmentsCount }} attachments">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="2"
                        d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                </svg>
                <span>{{ $attachmentsCount }}</span>
            </span>
        @endif

        <svg class="w-4 h-4 text-gray-300 group-hover:text-gray-500 dark:text-gray-600 dark:group-hover:text-gray-400 shrink-0"
            fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M9 5l7 7-7 7" />
        </svg>
    </div>
</div>
