<?php

namespace App\Support;

use App\Models\BudgetEntry;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Laba/rugi & rekonsiliasi semua project satu perusahaan (menu Project Finance).
 *
 * Laba = pemasukan - pengeluaran dari Budget. Invoice lunas sudah tercatat di Budget, jadi dari
 * tabel invoice hanya diambil yang sudah ditagih tapi belum dibayar. Semua nilai sebelum pajak.
 */
class ProjectFinance
{
    public const PERIODS = [
        'this_year' => 'This year',
        'last_12_months' => 'Last 12 months',
        'last_year' => 'Last year',
        'all' => 'All time',
    ];

    private const MATCH_DAYS = 14;

    private const UNPAID = ['sent', 'overdue'];

    private ?Collection $projects = null;

    public function __construct(private User $user)
    {
    }

    /** @return array{totals: array, months: Collection, projects: Collection, budget: array, billing: array, categories: Collection} */
    public function profitAndLoss(string $period): array
    {
        [$from, $to] = $this->range($period);
        $projects = $this->projects();
        $ids = $projects->pluck('id');

        $entries = BudgetEntry::whereIn('project_id', $ids)
            ->when($from, fn ($q) => $q->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to))
            ->orderBy('entry_date')->get(['project_id', 'type', 'category', 'amount', 'entry_date']);
        // Draft & invoice batal belum/tidak ditagihkan ke client.
        $billed = Invoice::whereIn('project_id', $ids)->whereIn('status', ['paid', ...self::UNPAID])
            ->when($from, fn ($q) => $q->whereDate('issue_date', '>=', $from)->whereDate('issue_date', '<=', $to))
            ->get(['project_id', 'status', 'subtotal', 'due_date']);
        $unpaid = $billed->whereIn('status', self::UNPAID)->groupBy('project_id');
        // Anggaran berlaku untuk seluruh umur project, jadi pemakaiannya tidak ikut filter periode.
        $spent = BudgetEntry::whereIn('project_id', $ids)->where('type', 'expense')
            ->groupBy('project_id')->selectRaw('project_id, sum(amount) as total')->pluck('total', 'project_id');
        $byProject = $entries->groupBy('project_id');

        $rows = $projects
            ->map(fn (Project $project) => [
                'project' => $project,
                ...$this->figures($byProject->get($project->id, collect()), (float) $unpaid->get($project->id, collect())->sum('subtotal')),
                'budget' => (float) $project->budget,
                'budget_used' => $project->budget > 0 ? round($spent->get($project->id, 0) / $project->budget * 100, 1) : null,
            ])
            // Project arsip tanpa aktivitas di periode ini hanya memenuhi tabel.
            ->reject(fn ($row) => $row['project']->archived_at && ! $row['income'] && ! $row['expenses'] && ! $row['awaiting'])
            ->sortByDesc(fn ($row) => $row['income'] + $row['expenses'] + $row['awaiting'])
            ->values();

        return [
            'totals' => $this->figures($entries, (float) $unpaid->flatten(1)->sum('subtotal')),
            'months' => $this->timeline($entries, $from, $to),
            'projects' => $rows,
            'budget' => $this->budgetTotals($projects, $spent),
            'billing' => $this->billingTotals($billed),
            'categories' => $entries->where('type', 'expense')->groupBy('category')
                ->map(fn ($group) => (float) $group->sum('amount'))->sortDesc(),
        ];
    }

    /** Hanya project yang punya anggaran; pengeluaran project lain tidak punya pembanding. */
    private function budgetTotals(Collection $projects, Collection $spent): array
    {
        $budgeted = $projects->filter(fn (Project $project) => $project->budget > 0);
        $over = $budgeted->map(fn (Project $project) => (float) $spent->get($project->id, 0) - (float) $project->budget)->filter(fn ($excess) => $excess > 0);
        $total = (float) $budgeted->sum('budget');
        $used = (float) $budgeted->sum(fn (Project $project) => $spent->get($project->id, 0));

        return [
            'total' => $total,
            'used' => $used,
            'remaining' => $total - $used,
            'percent' => $total > 0 ? round($used / $total * 100, 1) : null,
            'projects' => $budgeted->count(),
            'over_count' => $over->count(),
            'over_amount' => (float) $over->sum(),
        ];
    }

    private function billingTotals(Collection $billed): array
    {
        [$paid, $unpaid] = $billed->partition(fn (Invoice $invoice) => $invoice->status === 'paid');
        [$overdue, $waiting] = $unpaid->partition(fn (Invoice $invoice) => $invoice->due_date->lt(now()->startOfDay()));

        return [
            'total' => (float) $billed->sum('subtotal'),
            'paid' => (float) $paid->sum('subtotal'),
            'waiting' => (float) $waiting->sum('subtotal'),
            'overdue' => (float) $overdue->sum('subtotal'),
        ];
    }

    /** Hal yang membuat angka laba belum bisa dipercaya. Tidak ikut filter periode. */
    public function checks(): array
    {
        $projects = $this->projects()->keyBy('id');
        $ids = $projects->keys();

        $paid = Invoice::with(['client:id,name', 'budgetEntry:id,invoice_id'])
            ->whereIn('project_id', $ids)->where('status', 'paid')->where('subtotal', '>', 0)->latest('paid_at')->get();
        $manualIncome = BudgetEntry::whereIn('project_id', $ids)->where('type', 'income')->whereNull('invoice_id')
            ->orderByDesc('entry_date')->get()->groupBy('project_id');
        [$recorded, $unrecorded] = $paid->partition(fn (Invoice $invoice) => $invoice->budgetEntry !== null);

        // Nominal sama saja belum cukup: tagihan bulanan nominalnya memang berulang, jadi tanggalnya harus berdekatan.
        $matches = fn (BudgetEntry $entry, Invoice $invoice) => $entry->reference === $invoice->invoice_number
            || (in_array((float) $entry->amount, [(float) $invoice->subtotal, (float) $invoice->total], true)
                && abs($entry->entry_date->diffInDays($invoice->paid_at ?? $invoice->issue_date)) <= self::MATCH_DAYS);

        return [
            'unrecorded' => $unrecorded->map(fn (Invoice $invoice) => [
                'invoice' => $invoice,
                'project' => $projects[$invoice->project_id],
                // Yang nominal/nomornya cocok ditaruh paling atas sebagai saran.
                'candidates' => $manualIncome->get($invoice->project_id, collect())
                    ->sortByDesc(fn (BudgetEntry $entry) => $matches($entry, $invoice))->values(),
                'suggested' => $manualIncome->get($invoice->project_id, collect())
                    ->first(fn (BudgetEntry $entry) => $matches($entry, $invoice))?->id,
            ])->values(),
            'duplicates' => $recorded->flatMap(fn (Invoice $invoice) => $manualIncome->get($invoice->project_id, collect())
                ->filter(fn (BudgetEntry $entry) => $matches($entry, $invoice))
                ->map(fn (BudgetEntry $entry) => ['entry' => $entry, 'invoice' => $invoice, 'project' => $projects[$invoice->project_id]]))
                ->unique(fn ($row) => $row['entry']->id)->values(),
            'overdue' => Invoice::with('client:id,name')->whereIn('project_id', $ids)->whereIn('status', self::UNPAID)
                ->whereDate('due_date', '<', now()->toDateString())->orderBy('due_date')->get()
                ->map(fn (Invoice $invoice) => ['invoice' => $invoice, 'project' => $projects[$invoice->project_id]]),
            'no_receipt' => BudgetEntry::whereIn('project_id', $ids)->where('type', 'expense')->whereNull('attachment_path')
                ->groupBy('project_id')->selectRaw('project_id, count(*) as entries, sum(amount) as total')->orderByDesc('total')->toBase()->get()
                ->map(fn ($row) => ['project' => $projects[$row->project_id], 'entries' => (int) $row->entries, 'total' => (float) $row->total]),
            'no_budget' => $projects->filter(fn (Project $project) => $project->status === 'active' && ! $project->archived_at && ! ($project->budget > 0))->values(),
        ];
    }

    /** Project perusahaan user; super admin tanpa perusahaan melihat semuanya. */
    private function projects(): Collection
    {
        return $this->projects ??= Project::query()
            ->when($this->user->company_id, fn ($q, $companyId) => $q->where('company_id', $companyId))
            ->orderBy('name')->get();
    }

    private function figures(Collection $entries, float $awaiting): array
    {
        $income = (float) $entries->where('type', 'income')->sum('amount');
        $expenses = (float) $entries->where('type', 'expense')->sum('amount');
        $profit = $income - $expenses;

        return [
            'income' => $income,
            'expenses' => $expenses,
            'profit' => $profit,
            'margin' => $income > 0 ? round($profit / $income * 100, 1) : null,
            'awaiting' => $awaiting,
            'projected' => $profit + $awaiting,
        ];
    }

    /** @return array{0: ?CarbonImmutable, 1: ?CarbonImmutable} */
    private function range(string $period): array
    {
        $now = CarbonImmutable::now();

        return match ($period) {
            'last_12_months' => [$now->startOfMonth()->subMonths(11), $now->endOfMonth()],
            'last_year' => [$now->startOfYear()->subYear(), $now->startOfYear()->subDay()],
            'all' => [null, null],
            default => [$now->startOfYear(), $now->endOfYear()],
        };
    }

    /** Per bulan; per tahun kalau rentangnya lebih dari 24 bulan. */
    private function timeline(Collection $entries, ?CarbonImmutable $from, ?CarbonImmutable $to): Collection
    {
        $from ??= CarbonImmutable::parse($entries->first()?->entry_date ?? now());
        $to ??= CarbonImmutable::parse($entries->last()?->entry_date ?? now());
        $from = $from->startOfMonth();
        $yearly = $from->addMonths(24)->lte($to);
        $sameYear = $from->year === $to->year;
        [$key, $label] = $yearly ? ['Y', 'Y'] : ['Y-m', $sameYear ? 'M' : 'M Y'];
        $cursor = $yearly ? $from->startOfYear() : $from;
        $grouped = $entries->groupBy(fn ($entry) => $entry->entry_date->format($key));

        $points = collect();
        while ($cursor->lte($to)) {
            $points->push(['label' => $cursor->format($label), 'future' => $cursor->isFuture(), ...$this->figures($grouped->get($cursor->format($key), collect()), 0)]);
            $cursor = $yearly ? $cursor->addYear() : $cursor->addMonth();
        }

        return $points;
    }
}
