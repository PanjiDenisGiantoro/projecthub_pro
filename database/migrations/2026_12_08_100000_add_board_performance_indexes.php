<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->index(['project_id', 'board_column_id', 'deleted_at', 'sort_order'], 'idx_tasks_board_order');
            $table->index(['project_id', 'deleted_at', 'status'], 'idx_tasks_project_status');
            $table->index(['project_id', 'deleted_at', 'due_date'], 'idx_tasks_project_due');
        });

        Schema::table('task_checklist_items', function (Blueprint $table) {
            $table->index(['checklist_id', 'is_done'], 'idx_checklist_items_done');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex('idx_tasks_board_order');
            $table->dropIndex('idx_tasks_project_status');
            $table->dropIndex('idx_tasks_project_due');
        });

        Schema::table('task_checklist_items', function (Blueprint $table) {
            $table->dropIndex('idx_checklist_items_done');
        });
    }
};
