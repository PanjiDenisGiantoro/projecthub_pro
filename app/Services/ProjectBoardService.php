<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProjectBoardService
{
    public const PER_COLUMN_LIMIT = 25;
    public const MAX_PER_COLUMN_LIMIT = 100;

    public const CARD_COLUMNS = [
        'tasks.id',
        'tasks.project_id',
        'tasks.board_column_id',
        'tasks.milestone_id',
        'tasks.sprint_id',
        'tasks.title',
        'tasks.assigned_to',
        'tasks.status',
        'tasks.priority',
        'tasks.due_date',
        'tasks.completed_at',
        'tasks.sort_order',
        'tasks.cover_image_path',
        'tasks.updated_at',
    ];

    /**
     * Load paginated initial slice of tasks across all columns for a project board.
     *
     * @param  Collection<int, \App\Models\BoardColumn>  $columns
     * @return array{
     *     tasksByColumn: Collection<int, Collection<int, Task>>,
     *     columnTotals: array<int, int>,
     *     columnMeta: array<int, array{loaded: int, total: int, has_more: bool}>,
     *     totalTasks: int,
     *     perColumn: int
     * }
     */
    public function loadBoard(Project $project, Collection $columns, array $filters = [], int $perColumn = self::PER_COLUMN_LIMIT): array
    {
        $perColumn = max(1, min(self::MAX_PER_COLUMN_LIMIT, $perColumn));
        $columnIds = $columns->pluck('id')->map(fn ($id) => (int) $id)->values()->all();

        if (empty($columnIds)) {
            return [
                'tasksByColumn' => collect(),
                'columnTotals' => [],
                'columnMeta' => [],
                'totalTasks' => 0,
                'perColumn' => $perColumn,
            ];
        }

        // 1. Exact task totals per column (respecting active filters)
        $rawTotals = $this->baseQuery($project, $filters)
            ->whereIn('tasks.board_column_id', $columnIds)
            ->selectRaw('tasks.board_column_id, COUNT(*) as total')
            ->groupBy('tasks.board_column_id')
            ->pluck('total', 'board_column_id');

        $columnTotals = [];
        foreach ($columnIds as $cid) {
            $columnTotals[$cid] = (int) ($rawTotals[$cid] ?? 0);
        }

        // 2. Fetch top N task IDs per column in a single window-function query
        $rankedSub = $this->baseQuery($project, $filters)
            ->whereIn('tasks.board_column_id', $columnIds)
            ->selectRaw('tasks.id, ROW_NUMBER() OVER (PARTITION BY tasks.board_column_id ORDER BY tasks.sort_order ASC, tasks.id ASC) as rn');

        $taskIds = DB::query()
            ->fromSub($rankedSub, 'ranked_tasks')
            ->where('rn', '<=', $perColumn)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        // 3. Hydrate lightweight card models + SQL-aggregated checklist counts
        $tasks = $this->hydrateCardTasks($taskIds);
        $grouped = $tasks->groupBy('board_column_id');

        $tasksByColumn = collect();
        $columnMeta = [];
        foreach ($columnIds as $cid) {
            $colTasks = $grouped->get($cid, collect())->values();
            $total = $columnTotals[$cid];
            $loaded = $colTasks->count();

            $tasksByColumn->put($cid, $colTasks);
            $columnMeta[$cid] = [
                'loaded' => $loaded,
                'total' => $total,
                'has_more' => $loaded < $total,
            ];
        }

        return [
            'tasksByColumn' => $tasksByColumn,
            'columnTotals' => $columnTotals,
            'columnMeta' => $columnMeta,
            'totalTasks' => array_sum($columnTotals),
            'perColumn' => $perColumn,
        ];
    }

    /**
     * Load a single page of tasks for one column (used by "Load more" / infinite scroll).
     *
     * @return array{tasks: Collection<int, Task>, loaded: int, total: int, has_more: bool}
     */
    public function loadColumnPage(
        Project $project,
        int $columnId,
        array $filters = [],
        int $offset = 0,
        int $limit = self::PER_COLUMN_LIMIT
    ): array {
        $offset = max(0, $offset);
        $limit = max(1, min(self::MAX_PER_COLUMN_LIMIT, $limit));

        $base = $this->baseQuery($project, $filters)
            ->where('tasks.board_column_id', $columnId);

        $total = (clone $base)->count();

        $taskIds = (clone $base)
            ->orderBy('tasks.sort_order')
            ->orderBy('tasks.id')
            ->offset($offset)
            ->limit($limit)
            ->pluck('tasks.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $tasks = $this->hydrateCardTasks($taskIds);
        $loaded = $offset + $tasks->count();

        return [
            'tasks' => $tasks,
            'loaded' => $loaded,
            'total' => $total,
            'has_more' => $loaded < $total,
        ];
    }

    /**
     * Hydrate tasks with only card/list-required columns and lightweight relations.
     *
     * @param  array<int, int>  $taskIds
     * @return Collection<int, Task>
     */
    public function hydrateCardTasks(array $taskIds): Collection
    {
        if (empty($taskIds)) {
            return collect();
        }

        $tasks = Task::query()
            ->select(self::CARD_COLUMNS)
            ->whereIn('tasks.id', $taskIds)
            ->with([
                'assignee:id,name,avatar',
                'members:id,name,avatar',
                'labels:id,name,color',
                'boardColumn:id,is_done,slug',
            ])
            ->withCount(['comments', 'attachments'])
            ->orderBy('tasks.sort_order')
            ->orderBy('tasks.id')
            ->get();

        $this->attachChecklistCounts($tasks);

        return $tasks;
    }

    /**
     * Compute checklist done/total counts in a single SQL query without hydrating
     * TaskChecklist or TaskChecklistItem Eloquent models.
     *
     * @param  Collection<int, Task>  $tasks
     */
    public function attachChecklistCounts(Collection $tasks): void
    {
        if ($tasks->isEmpty()) {
            return;
        }

        $taskIds = $tasks->pluck('id')->all();

        $counts = DB::table('task_checklists')
            ->join('task_checklist_items', 'task_checklist_items.checklist_id', '=', 'task_checklists.id')
            ->whereIn('task_checklists.task_id', $taskIds)
            ->groupBy('task_checklists.task_id')
            ->selectRaw('task_checklists.task_id, COUNT(*) as total_count, SUM(CASE WHEN task_checklist_items.is_done = 1 THEN 1 ELSE 0 END) as done_count')
            ->get()
            ->keyBy('task_id');

        foreach ($tasks as $task) {
            $row = $counts->get($task->id);
            $task->setAttribute('checklist_total_count', $row ? (int) $row->total_count : 0);
            $task->setAttribute('checklist_done_count', $row ? (int) $row->done_count : 0);
        }
    }

    /**
     * Extract normalized board filters from an HTTP request.
     */
    public function extractFilters(\Illuminate\Http\Request $request): array
    {
        return array_filter([
            'assignee' => $request->query('assignee'),
            'due_date' => $request->query('due_date'),
            'label' => $request->query('label'),
            'priority' => $request->query('priority'),
            'milestone' => $request->query('milestone'),
            'sprint' => $request->query('sprint'),
            'search' => trim((string) $request->query('search', '')),
        ], fn ($v) => $v !== null && $v !== '');
    }

    /**
     * Base filtered task query for a project.
     */
    protected function baseQuery(Project $project, array $filters = []): Builder
    {
        $query = Task::query()->where('tasks.project_id', $project->id);

        if (! empty($filters['assignee'])) {
            $assigneeId = (int) $filters['assignee'];
            $query->where(function (Builder $q) use ($assigneeId) {
                $q->where('tasks.assigned_to', $assigneeId)
                    ->orWhereExists(function ($sub) use ($assigneeId) {
                        $sub->selectRaw('1')
                            ->from('task_members')
                            ->whereColumn('task_members.task_id', 'tasks.id')
                            ->where('task_members.user_id', $assigneeId);
                    });
            });
        }

        if (! empty($filters['priority'])) {
            $priority = strtolower((string) $filters['priority']);
            if ($priority === 'urgent') {
                $query->whereIn('tasks.priority', ['urgent', 'critical']);
            } else {
                $query->where('tasks.priority', $priority);
            }
        }

        if (! empty($filters['label'])) {
            $labelId = (int) $filters['label'];
            $query->whereExists(function ($sub) use ($labelId) {
                $sub->selectRaw('1')
                    ->from('task_labels')
                    ->whereColumn('task_labels.task_id', 'tasks.id')
                    ->where('task_labels.label_id', $labelId);
            });
        }

        if (! empty($filters['milestone'])) {
            $query->where('tasks.milestone_id', (int) $filters['milestone']);
        }

        if (! empty($filters['sprint'])) {
            $query->where('tasks.sprint_id', (int) $filters['sprint']);
        }

        if (! empty($filters['due_date'])) {
            $due = (string) $filters['due_date'];
            $today = now()->toDateString();

            if ($due === 'today') {
                $query->whereDate('tasks.due_date', $today);
            } elseif ($due === 'week') {
                $query->whereBetween('tasks.due_date', [
                    now()->startOfWeek()->toDateString(),
                    now()->endOfWeek()->toDateString(),
                ]);
            } elseif ($due === 'overdue') {
                $query->whereNotNull('tasks.due_date')
                    ->whereDate('tasks.due_date', '<', $today)
                    ->whereNull('tasks.completed_at')
                    ->where(function (Builder $q) {
                        $q->whereHas('boardColumn', fn ($bc) => $bc->where('is_done', false))
                            ->orWhere(fn ($q2) => $q2->whereNull('tasks.board_column_id')->where('tasks.status', '!=', 'done'));
                    });
            } elseif ($due === 'completed') {
                $query->whereNotNull('tasks.completed_at');
            }
        }

        if (! empty($filters['search'])) {
            $search = (string) $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('tasks.title', 'like', "%{$search}%")
                    ->orWhere('tasks.description', 'like', "%{$search}%");
            });
        }

        return $query;
    }
}
