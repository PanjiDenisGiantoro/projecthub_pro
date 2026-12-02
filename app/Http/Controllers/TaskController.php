<?php

namespace App\Http\Controllers;

use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\Task;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function __construct(private NotificationService $notifier) {}

    public function index(Request $request, Project $project)
    {
        // Task bisa punya >1 assignee (members); assigned_to = assignee utama.
        $query = $project->tasks()->with(['assignee', 'members:id,name,avatar', 'milestone', 'sprint:id,name', 'creator'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->assigned_to, fn($q) => $q->where(fn ($w) => $w->where('assigned_to', $request->assigned_to)
                ->orWhereHas('members', fn ($m) => $m->where('users.id', $request->assigned_to))))
            ->when($request->created_by, fn($q) => $q->where('created_by', $request->created_by));

        return response()->json($query->latest()->paginate(20));
    }

    public function store(Request $request, Project $project)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'assigned_to' => ['nullable', Rule::exists('users', 'id')->where('company_id', $project->company_id)],
            'member_ids' => 'nullable|array',
            'member_ids.*' => [Rule::exists('users', 'id')->where('company_id', $project->company_id)],
            'milestone_id' => 'nullable|exists:milestones,id',
            'sprint_id' => 'nullable|exists:sprints,id',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date',
            'priority' => 'in:low,medium,high,urgent',
            'estimated_hours' => 'nullable|integer|min:1',
            'story_points' => 'nullable|integer|min:0|max:100',
        ]);

        $todoColumn = BoardColumn::where('project_id', $project->id)
            ->where('is_done', false)
            ->orderBy('sort_order')
            ->first();

        $task = $project->tasks()->create([
            ...$request->only('title', 'description', 'assigned_to', 'milestone_id', 'sprint_id', 'priority', 'start_date', 'due_date', 'estimated_hours', 'story_points', 'ticket_id'),
            'status' => $todoColumn->slug ?? 'todo',
            'board_column_id' => $todoColumn->id ?? null,
            'created_by' => $request->user()->id,
        ]);

        if ($request->has('member_ids') || $task->assigned_to) {
            $this->syncAssignees($task, (array) $request->input('member_ids', []), $task->assigned_to);
        }

        if ($task->assigned_to) {
            $this->notifier->send(
                $task->assigned_to,
                'task_assigned',
                'New Task Assigned',
                "You have been assigned task: {$task->title}",
                ['task_id' => $task->id, 'project_id' => $project->id]
            );
        }

        return response()->json($task->load(['assignee', 'members:id,name,avatar', 'milestone']), 201);
    }

    public function show(Project $project, Task $task)
    {
        return response()->json($task->load(['assignee', 'members:id,name,avatar', 'milestone', 'creator', 'timeLogs.user']));
    }

    public function update(Request $request, Project $project, Task $task)
    {
        $oldStatus = $task->status;

        $request->validate([
            'sprint_id' => 'nullable|exists:sprints,id',
            'start_date' => 'nullable|date',
            'story_points' => 'nullable|integer|min:0|max:100',
            'assigned_to' => ['nullable', Rule::exists('users', 'id')->where('company_id', $project->company_id)],
            'member_ids' => 'nullable|array',
            'member_ids.*' => [Rule::exists('users', 'id')->where('company_id', $project->company_id)],
        ]);

        $task->update($request->only(
            'title', 'description', 'assigned_to', 'milestone_id', 'sprint_id',
            'status', 'priority', 'start_date', 'due_date', 'estimated_hours', 'story_points'
        ));

        // member_ids dikirim → set ulang semua assignee (kosong = lepas semua).
        if ($request->has('member_ids')) {
            $this->syncAssignees($task, (array) $request->input('member_ids', []), $request->input('assigned_to'));
        } elseif ($request->filled('assigned_to')) {
            $task->members()->syncWithoutDetaching([(int) $request->input('assigned_to')]);
        }

        if ($oldStatus !== $task->status) {
            $this->notifier->send(
                $task->creator->id ?? $project->manager_id,
                'task_status_changed',
                'Task Status Updated',
                "Task \"{$task->title}\" changed from {$oldStatus} to {$task->status}",
                ['task_id' => $task->id]
            );
        }

        return response()->json($task->fresh()->load(['assignee', 'members:id,name,avatar', 'milestone']));
    }

    /**
     * Set assignee task (sama dengan web TaskWebController::syncTaskMembers): semua id jadi
     * anggota task, assigned_to = $assignedTo atau anggota pertama.
     */
    private function syncAssignees(Task $task, array $memberIds, $assignedTo = null): void
    {
        $memberIds  = array_values(array_unique(array_filter(array_map('intval', $memberIds))));
        $assignedTo = $assignedTo ? (int) $assignedTo : null;

        if ($assignedTo && ! in_array($assignedTo, $memberIds, true)) {
            array_unshift($memberIds, $assignedTo);
        }

        $old = $task->members()->pluck('users.id')->sort()->values()->all();
        $task->members()->sync($memberIds);

        if ($old !== collect($memberIds)->sort()->values()->all() && function_exists('activity')) {
            activity('task')->performedOn($task)->causedBy(auth()->user())
                ->withProperties([
                    'member_names' => \App\Models\User::whereIn('id', $memberIds)->pluck('name')->implode(', '),
                    'count'        => count($memberIds),
                ])
                ->log('members_updated');
        }

        $primary = $assignedTo ?: ($memberIds[0] ?? null);
        if (! in_array($task->assigned_to, $memberIds, true) || $assignedTo) {
            $task->update(['assigned_to' => $primary]);
        }
    }

    public function destroy(Project $project, Task $task)
    {
        $task->delete();
        return response()->json(['message' => 'Task deleted.']);
    }
}
