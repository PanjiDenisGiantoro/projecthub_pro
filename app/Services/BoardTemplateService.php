<?php

namespace App\Services;

use App\Models\BoardColumnTemplate;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menerapkan template kolom ke board project, termasuk project yang sudah punya
 * kolom & task. Tidak ada task yang dihapus: isi kolom lama yang tidak dipakai
 * lagi dipindahkan ke kolom baru yang setara.
 */
class BoardTemplateService
{
    /**
     * Kolom hasil template, dengan slug yang dinormalkan.
     *
     * Dashboard, laporan, sprint & reminder membaca status literal 'todo',
     * 'in_progress' dan 'done'. Supaya angkanya tetap benar di semua template,
     * dua kolom aktif pertama dan kolom selesai pertama selalu memakai slug itu
     * (mis. "Diterima" pada template HR ber-slug 'done').
     *
     * @param  iterable<array{name: string, slug: string, color: ?string, is_done: bool}>  $items
     * @return list<array{name: string, slug: string, color: string, icon: string, is_done: bool, sort_order: int}>
     */
    public static function targets(iterable $items): array
    {
        $items = array_values(is_array($items) ? $items : iterator_to_array($items));
        $last = count($items) - 1;

        // Board tanpa kolom selesai membuat task tidak pernah terhitung selesai.
        if ($last > 0 && ! array_filter($items, fn ($i) => $i['is_done'])) {
            $items[$last]['is_done'] = true;
        }

        $active = array_keys(array_filter($items, fn ($i) => ! $i['is_done']));
        $done = array_keys(array_filter($items, fn ($i) => $i['is_done']));

        $slugs = [];
        if (isset($active[0])) {
            $slugs[$active[0]] = 'todo';
        }
        if (isset($active[1])) {
            $slugs[$active[1]] = 'in_progress';
        }
        if (isset($done[0])) {
            $slugs[$done[0]] = 'done';
        }

        $targets = [];
        foreach ($items as $i => $item) {
            if (! isset($slugs[$i])) {
                $base = mb_substr($item['slug'] !== '' ? $item['slug'] : 'kolom', 0, 45);
                $slug = $base;
                for ($n = 2; in_array($slug, ['todo', 'in_progress', 'done', ...$slugs], true); $n++) {
                    $slug = "{$base}_{$n}";
                }
                $slugs[$i] = $slug;
            }

            $targets[] = [
                'name' => $item['name'],
                'slug' => $slugs[$i],
                'color' => $item['color'] ?: 'gray',
                'icon' => match ($slugs[$i]) {
                    'in_progress' => 'flame',
                    'review' => 'shield',
                    'done' => 'check',
                    default => 'clipboard',
                },
                'is_done' => (bool) $item['is_done'],
                'sort_order' => $i,
            ];
        }

        return $targets;
    }

    /**
     * Tujuan tiap kolom lama: slug sama → tetap; kolom selesai → kolom selesai;
     * sisanya → kolom aktif di urutan yang sama (atau yang terakhir).
     *
     * @param  iterable<array{id: int, slug: string, is_done: bool}>  $columns  urut sesuai board
     * @return array<int, string> id kolom lama => slug kolom baru
     */
    public static function mapping(iterable $columns, array $targets): array
    {
        $slugs = array_column($targets, 'slug');
        $active = array_values(array_column(array_filter($targets, fn ($t) => ! $t['is_done']), 'slug'));
        $done = array_values(array_column(array_filter($targets, fn ($t) => $t['is_done']), 'slug'));

        $map = [];
        $position = 0;
        foreach ($columns as $column) {
            $pool = ($column['is_done'] ? $done : $active) ?: $slugs;
            $index = $column['is_done'] ? 0 : min($position, count($pool) - 1);
            $map[$column['id']] = in_array($column['slug'], $slugs, true) ? $column['slug'] : $pool[$index];

            if (! $column['is_done']) {
                $position++;
            }
        }

        return $map;
    }

    /** Pratinjau untuk modal: kolom baru + ke mana isi tiap kolom lama pindah. */
    public function preview(Project $project, BoardColumnTemplate $template): array
    {
        $targets = self::targets($this->rows($template->items));
        $columns = $project->boardColumns;
        $map = self::mapping($this->rows($columns), $targets);
        $names = array_column($targets, 'name', 'slug');

        return [
            'columns' => $targets,
            'moves' => $columns->map(fn ($c) => [
                'from' => $c->name,
                'to' => $names[$map[$c->id]],
                'count' => (int) ($c->tasks_count ?? 0),
            ])->filter(fn ($m) => $m['count'] > 0)->values()->all(),
        ];
    }

    public function apply(Project $project, BoardColumnTemplate $template): void
    {
        $this->applyItems($project, $this->rows($template->items));
    }

    /**
     * Kolom buatan sendiri dari form Create Project. Kalau tidak ada
     * yang ditandai selesai, kolom terakhir dianggap selesai (lihat targets()).
     *
     * @param  array<array{name: string, color: string, is_done?: mixed}>  $columns
     */
    public function applyCustom(Project $project, array $columns): void
    {
        $this->applyItems($project, array_map(fn ($c) => [
            'name' => $c['name'],
            'slug' => Str::slug($c['name'], '_'),
            'color' => $c['color'],
            'is_done' => ! empty($c['is_done']),
        ], array_values($columns)));
    }

    private function applyItems(Project $project, array $items): void
    {
        $targets = self::targets($items);
        if ($targets === []) {
            return;
        }

        DB::transaction(function () use ($project, $targets) {
            Project::withoutGlobalScopes()->whereKey($project->id)->lockForUpdate()->first();

            $old = $project->boardColumns()->get();
            $map = self::mapping($this->rows($old), $targets);

            $new = [];
            foreach ($targets as $target) {
                $new[$target['slug']] = $project->boardColumns()->updateOrCreate(
                    ['slug' => $target['slug']],
                    $target,
                );
            }

            foreach ($old as $column) {
                $target = $new[$map[$column->id]];
                if ($target->id === $column->id) {
                    continue;
                }

                // Termasuk task di tempat sampah, supaya tetap punya kolom kalau dipulihkan.
                // toBase(): updated_at jangan berubah, dipakai hitungan "selesai minggu ini".
                $tasks = fn () => Task::withTrashed()
                    ->where('project_id', $project->id)
                    ->where('board_column_id', $column->id)
                    ->toBase();

                // Status kustom ("QA", "On Hold", ...) dibiarkan; hanya status bawaan kolom yang ikut.
                $tasks()->where('status', $column->slug)->update(['status' => $target->slug]);

                $offset = (int) Task::withTrashed()->where('board_column_id', $target->id)->max('sort_order') + 1;
                $tasks()->update([
                    'sort_order' => DB::raw("sort_order + {$offset}"),
                    'board_column_id' => $target->id,
                ]);

                $column->delete();
            }
        });

        $project->unsetRelation('boardColumns');
    }

    private function rows(iterable $models): array
    {
        $rows = [];
        foreach ($models as $m) {
            $rows[] = [
                'id' => $m->id,
                'name' => $m->name,
                'slug' => (string) $m->slug,
                'color' => $m->color,
                'is_done' => (bool) $m->is_done,
            ];
        }

        return $rows;
    }
}
