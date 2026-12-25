<?php

namespace App\Http\Controllers\Web;

use App\Exports\GenericReportExport;
use App\Http\Controllers\Controller;
use App\Models\BudgetEntry;
use App\Models\Invoice;
use App\Models\User;
use App\Support\ProjectFinance;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/** Keuangan semua project perusahaan. Khusus admin. */
class ProjectFinanceWebController extends Controller
{
    public static function allows(User $user): bool
    {
        return $user->is_super_admin || $user->hasRole('admin');
    }

    public function index(Request $request)
    {
        abort_unless(self::allows($request->user()), 403);

        $finance = new ProjectFinance($request->user());
        $period = $this->period($request);
        $checks = $finance->checks();

        return view('finance.index', [
            ...$finance->profitAndLoss($period),
            'period' => $period,
            'periods' => ProjectFinance::PERIODS,
            'tab' => $request->query('tab') === 'review' ? 'review' : 'profit',
            'checks' => $checks,
            'checkCount' => collect($checks)->sum(fn ($items) => count($items)),
        ]);
    }

    public function export(Request $request)
    {
        abort_unless(self::allows($request->user()), 403);

        $period = $this->period($request);
        $data = (new ProjectFinance($request->user()))->profitAndLoss($period);
        $rows = $data['projects']->map(fn ($row) => [...$row, 'project' => $row['project']->name])
            ->push(['project' => 'Total', ...$data['totals'], 'budget' => $data['budget']['total'], 'budget_used' => $data['budget']['percent']]);

        return Excel::download(new GenericReportExport([
            'project' => 'Project',
            'income' => 'Income',
            'expenses' => 'Expenses',
            'profit' => 'Profit / Loss',
            'margin' => 'Margin (%)',
            'awaiting' => 'Awaiting Payment',
            'projected' => 'Projected Profit',
            'budget' => 'Budget',
            'budget_used' => 'Budget Used (%)',
        ], $rows, 'Project Finance'), "project-finance-{$period}-" . now()->format('Ymd') . '.xlsx');
    }

    /** Catat invoice lunas sebagai pemasukan, atau tautkan ke pemasukan manual yang sudah ada. */
    public function recordInvoice(Request $request, Invoice $invoice)
    {
        abort_unless(self::allows($request->user()), 403);

        $data = $request->validate(['budget_entry_id' => 'nullable|integer']);
        $entry = null;
        if (! empty($data['budget_entry_id'])) {
            $entry = BudgetEntry::where('project_id', $invoice->project_id)->where('type', 'income')
                ->whereNull('invoice_id')->find($data['budget_entry_id']);
            if (! $entry) {
                return back()->with('error', 'That income entry is no longer available. Please choose again.');
            }
        }

        if (! $invoice->recordIncome($request->user(), $entry)) {
            return back()->with('error', 'This invoice is not a paid project invoice, or it is already recorded.');
        }

        return back()->with('success', $entry
            ? "Invoice {$invoice->invoice_number} linked to the existing income."
            : "Invoice {$invoice->invoice_number} recorded as income.");
    }

    private function period(Request $request): string
    {
        $period = $request->query('period');

        return is_string($period) && isset(ProjectFinance::PERIODS[$period]) ? $period : 'this_year';
    }
}
