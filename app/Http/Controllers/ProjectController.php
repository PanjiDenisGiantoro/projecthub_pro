<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Support\PlanLimits;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // ?archived=1 → hanya project arsip; default project arsip disembunyikan.
        $query = Project::with(['client', 'manager', 'members.user'])
            ->when($request->boolean('archived'), fn ($q) => $q->archived(), fn ($q) => $q->notArchived())
            ->when($request->status, fn($q) => $q->where('status', $request->status));

        if ($user->hasRole('client')) {
            $query->where('client_id', $user->id);
        }

        return response()->json($query->latest()->paginate(15));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'client_id' => 'nullable|exists:users,id',
            'manager_id' => 'nullable|exists:users,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'budget' => 'nullable|numeric|min:0',
            'status' => 'in:draft,active,on_hold,completed,cancelled',
        ]);

        $request->validate([
            'budget_alert_threshold' => 'nullable|numeric|min:0|max:100',
            'github_repo_url' => 'nullable|string|max:255',
        ]);

        $limits = PlanLimits::current();
        if (! $limits->canAddProject()) {
            return response()->json(['message' => $limits->limitMessage('project'), 'upgrade_url' => route('billing.renew')], 403);
        }

        $project = Project::create($request->only(
            'name', 'description', 'client_id', 'manager_id',
            'status', 'start_date', 'end_date', 'budget',
            'budget_alert_threshold', 'github_repo_url'
        ));

        return response()->json($project->load(['client', 'manager']), 201);
    }

    public function show(Project $project)
    {
        $this->authorizeProjectAccess($project);
        return response()->json($project->load(['client', 'manager', 'members.user', 'milestones']));
    }

    public function update(Request $request, Project $project)
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'status' => 'sometimes|in:draft,active,on_hold,completed,cancelled',
            'progress' => 'sometimes|integer|min:0|max:100',
            'end_date' => 'sometimes|nullable|date',
            'budget' => 'sometimes|nullable|numeric|min:0',
            'client_id' => 'sometimes|nullable|exists:users,id',
            'manager_id' => 'sometimes|nullable|exists:users,id',
            'start_date' => 'sometimes|nullable|date',
            'budget_alert_threshold' => 'sometimes|nullable|numeric|min:0|max:100',
            'github_repo_url' => 'sometimes|nullable|string|max:255',
        ]);

        $project->update($request->only(
            'name', 'description', 'client_id', 'manager_id',
            'status', 'start_date', 'end_date', 'budget', 'progress',
            'budget_alert_threshold', 'github_repo_url'
        ));

        return response()->json($project->fresh()->load(['client', 'manager']));
    }

    /** Project tidak bisa dihapus — pakai POST /projects/{project}/archive. */
    public function destroy(Project $project)
    {
        return response()->json([
            'message' => 'Project tidak bisa dihapus. Gunakan arsip; project yang diarsipkan tetap dihitung ke limit paket.',
        ], 403);
    }

    public function archive(Request $request, Project $project)
    {
        $this->authorizeArchive($request, $project);

        if (! $project->isArchived()) {
            $project->archive($request->user());
        }

        return response()->json(['message' => 'Project diarsipkan.', 'data' => $project->fresh()]);
    }

    public function unarchive(Request $request, Project $project)
    {
        $this->authorizeArchive($request, $project);

        if ($project->isArchived()) {
            $project->unarchive();
        }

        return response()->json(['message' => 'Project diaktifkan kembali.', 'data' => $project->fresh()]);
    }

    /** Sama dengan web: arsip/aktifkan hanya untuk yang punya izin 'delete project' dan akses ke project tsb. */
    private function authorizeArchive(Request $request, Project $project): void
    {
        abort_unless($request->user()->can('delete project') && $request->user()->can('view', $project), 403,
            'Anda tidak punya izin mengarsipkan project ini.');
    }

    public function addMember(Request $request, Project $project)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'role' => 'required|in:developer,marketing',
            'max_hours_per_day' => 'integer|min:1|max:24',
        ]);

        $member = ProjectMember::updateOrCreate(
            ['project_id' => $project->id, 'user_id' => $request->user_id],
            ['role' => $request->role, 'max_hours_per_day' => $request->get('max_hours_per_day', 8)]
        );

        return response()->json($member->load('user'), 201);
    }

    public function removeMember(Project $project, $userId)
    {
        ProjectMember::where('project_id', $project->id)
            ->where('user_id', $userId)
            ->delete();

        return response()->json(['message' => 'Member removed.']);
    }

    private function authorizeProjectAccess(Project $project): void
    {
        $user = auth()->user();
        if ($user->hasRole(['admin', 'member'])) return;

        if ($user->hasRole('client') && $project->client_id !== $user->id) {
            abort(403, 'Access denied.');
        }
    }
}
