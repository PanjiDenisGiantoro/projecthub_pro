<?php

namespace Tests\Feature;

use App\Models\BoardColumn;
use App\Models\Label;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\TaskChecklist;
use App\Models\TaskChecklistItem;
use App\Models\User;
use App\Services\ProjectBoardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProjectBoardPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $member;
    private Project $project;
    /** @var array<int, BoardColumn> */
    private array $columns = [];

    protected function setUp(): void
    {
        parent::setUp();
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'tester', 'guard_name' => 'web']);
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->admin = User::where('email', 'admin@projecthub.pro')->firstOrFail();
        $this->member = User::factory()->create(['company_id' => $this->admin->company_id]);
        $this->member->assignRole('member');

        $this->project = Project::create([
            'name' => 'Large Board Project',
            'manager_id' => $this->admin->id,
            'status' => 'active',
            'company_id' => $this->admin->company_id,
        ]);
        ProjectMember::firstOrCreate(['project_id' => $this->project->id, 'user_id' => $this->admin->id], ['role' => 'lead']);
        ProjectMember::firstOrCreate(['project_id' => $this->project->id, 'user_id' => $this->member->id], ['role' => 'developer']);

        $defs = [
            ['name' => 'To Do', 'slug' => 'todo', 'color' => 'slate', 'is_done' => false, 'sort_order' => 1],
            ['name' => 'In Progress', 'slug' => 'in_progress', 'color' => 'blue', 'is_done' => false, 'sort_order' => 2],
            ['name' => 'Review', 'slug' => 'review', 'color' => 'purple', 'is_done' => false, 'sort_order' => 3],
            ['name' => 'Done', 'slug' => 'done', 'color' => 'emerald', 'is_done' => true, 'sort_order' => 4],
        ];
        foreach ($defs as $def) {
            $this->columns[] = BoardColumn::create(['project_id' => $this->project->id, ...$def]);
        }
    }

    private function seedManyTasks(int $perColumn = 80): void
    {
        $now = now();
        $rows = [];
        $priorities = ['low', 'medium', 'high', 'urgent'];

        foreach ($this->columns as $colIdx => $col) {
            for ($i = 0; $i < $perColumn; $i++) {
                $rows[] = [
                    'project_id' => $this->project->id,
                    'board_column_id' => $col->id,
                    'title' => "Task C{$colIdx}-#{$i}",
                    'description' => str_repeat('Detailed description payload for board performance testing. ', 6),
                    'status' => $col->slug,
                    'priority' => $priorities[$i % 4],
                    'sort_order' => $i,
                    'assigned_to' => ($i % 2 === 0) ? $this->admin->id : $this->member->id,
                    'created_by' => $this->admin->id,
                    'due_date' => $i === 5 ? $now->copy()->subDays(2)->toDateString() : ($i === 10 ? $now->toDateString() : null),
                    'completed_at' => $col->is_done ? $now : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('tasks')->insert($rows);
    }

    public function test_board_initial_load_paginates_320_tasks_and_keeps_queries_bounded(): void
    {
        $this->seedManyTasks(80); // 320 tasks total across 4 columns

        // Attach checklists to first task in col 0 to verify SQL checklist count aggregation
        $firstTask = Task::where('project_id', $this->project->id)
            ->where('board_column_id', $this->columns[0]->id)
            ->orderBy('sort_order')
            ->firstOrFail();

        $cl = TaskChecklist::create(['task_id' => $firstTask->id, 'title' => 'DoD', 'sort_order' => 1]);
        TaskChecklistItem::create(['checklist_id' => $cl->id, 'title' => 'Item 1', 'is_done' => true, 'sort_order' => 1]);
        TaskChecklistItem::create(['checklist_id' => $cl->id, 'title' => 'Item 2', 'is_done' => true, 'sort_order' => 2]);
        TaskChecklistItem::create(['checklist_id' => $cl->id, 'title' => 'Item 3', 'is_done' => false, 'sort_order' => 3]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($this->admin)
            ->get(route('projects.tab', [$this->project, 'tasks']));

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertOk();
        $html = $response->getContent();

        // Only PER_COLUMN_LIMIT cards rendered per column (4 * 25 = 100), not all 320!
        $expectedCards = count($this->columns) * ProjectBoardService::PER_COLUMN_LIMIT;
        $this->assertSame($expectedCards, substr_count($html, 'class="kanban-card '));

        // List rows are NOT duplicated in initial HTML (lazy-loaded on demand)
        $this->assertSame(0, substr_count($html, 'class="list-task-row '));

        // Aggregated checklist badge 2/3 rendered accurately without hydrating checklist models
        $this->assertStringContainsString('2/3', $html);

        // Accurate total count (80) shown in column metadata
        $this->assertStringContainsString('data-total-count="80"', $html);

        // Query count stays strictly bounded regardless of 320 tasks
        $this->assertLessThan(35, count($queries), 'Expected bounded SQL queries, got ' . count($queries));
    }

    public function test_board_column_pagination_and_lazy_list_view_endpoint(): void
    {
        $this->seedManyTasks(80); // 320 tasks total
        $col = $this->columns[0];

        // Page 2 of column 0 (offset 25, limit 25)
        $res = $this->actingAs($this->admin)
            ->getJson(route('tasks.board', [
                'project' => $this->project,
                'view' => 'board',
                'column_id' => $col->id,
                'offset' => 25,
                'limit' => 25,
            ]));

        $res->assertOk()
            ->assertJson([
                'ok' => true,
                'column_id' => $col->id,
                'count' => 25,
                'loaded' => 50,
                'total' => 80,
                'has_more' => true,
            ]);
        $this->assertSame(25, substr_count($res->json('html'), 'class="kanban-card '));

        // Last page (offset 75, limit 25 -> 5 remaining)
        $lastRes = $this->actingAs($this->admin)
            ->getJson(route('tasks.board', [
                'project' => $this->project,
                'view' => 'board',
                'column_id' => $col->id,
                'offset' => 75,
                'limit' => 25,
            ]));

        $lastRes->assertOk()
            ->assertJson([
                'ok' => true,
                'count' => 5,
                'loaded' => 80,
                'total' => 80,
                'has_more' => false,
            ]);

        // List view initial lazy load across all columns
        $listRes = $this->actingAs($this->admin)
            ->getJson(route('tasks.board', [
                'project' => $this->project,
                'view' => 'list',
                'limit' => 25,
            ]));

        $listRes->assertOk()
            ->assertJson([
                'ok' => true,
                'view' => 'list',
                'total_tasks' => 320,
            ]);
        $colPayload = $listRes->json('columns.' . $col->id);
        $this->assertSame(25, $colPayload['loaded']);
        $this->assertSame(80, $colPayload['total']);
        $this->assertTrue($colPayload['has_more']);
        $this->assertSame(25, substr_count($colPayload['html'], 'class="list-task-row '));
    }

    public function test_server_side_filters_find_tasks_beyond_first_page(): void
    {
        $this->seedManyTasks(80); // 320 tasks total
        $col = $this->columns[0];

        $sprint = Sprint::create(['project_id' => $this->project->id, 'name' => 'Sprint Deep', 'status' => 'active']);
        $milestone = Milestone::create(['project_id' => $this->project->id, 'title' => 'Milestone Deep', 'status' => 'pending']);
        $label = Label::create(['project_id' => $this->project->id, 'name' => 'Backend', 'color' => 'green']);

        // Pick a task deep at sort_order=70 (well beyond first 25 cards)
        $deepTask = Task::where('project_id', $this->project->id)
            ->where('board_column_id', $col->id)
            ->where('sort_order', 70)
            ->firstOrFail();
        $deepTask->update([
            'sprint_id' => $sprint->id,
            'milestone_id' => $milestone->id,
            'priority' => 'urgent',
        ]);
        $deepTask->labels()->attach($label->id);

        $res = $this->actingAs($this->admin)
            ->getJson(route('tasks.board', [
                'project' => $this->project,
                'view' => 'board',
                'sprint' => $sprint->id,
                'milestone' => $milestone->id,
                'label' => $label->id,
                'priority' => 'urgent',
                'assignee' => $deepTask->assigned_to,
            ]));

        $res->assertOk()
            ->assertJson([
                'ok' => true,
                'total_tasks' => 1,
            ]);
        $this->assertSame(1, $res->json("columns.{$col->id}.total"));
        $this->assertStringContainsString($deepTask->title, $res->json("columns.{$col->id}.html"));
    }

    public function test_bulk_reorder_cards_uses_constant_queries_and_preserves_unloaded_tail(): void
    {
        $this->seedManyTasks(80); // 80 tasks in col 0
        $col = $this->columns[0];

        $top25Ids = Task::where('project_id', $this->project->id)
            ->where('board_column_id', $col->id)
            ->orderBy('sort_order')
            ->limit(25)
            ->pluck('id')
            ->all();

        // Reverse top 25
        $reversed = array_reverse($top25Ids);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $res = $this->actingAs($this->admin)
            ->postJson(route('tasks.reorder', $this->project), [
                'board_column_id' => $col->id,
                'order' => $reversed,
            ]);

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $res->assertOk()->assertJson(['ok' => true]);

        // Bulk update uses a handful of queries, NOT 25 separate UPDATE statements
        $this->assertLessThan(12, count($queries), 'Expected bulk reorder SQL, got ' . count($queries));

        // Verify order: reversed 25 come first, remaining 55 stay strictly after
        $allOrderedIds = Task::where('project_id', $this->project->id)
            ->where('board_column_id', $col->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $this->assertSame($reversed, array_slice($allOrderedIds, 0, 25));
        $this->assertCount(80, $allOrderedIds);
    }
}
