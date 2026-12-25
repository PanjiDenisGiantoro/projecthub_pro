<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Concerns\HasPerPage;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use App\Services\NotificationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class InvoiceWebController extends Controller
{
    use HasPerPage;

    public function __construct(private NotificationService $notifier) {}

    public function index(Request $request)
    {
        $user      = auth()->user();
        $baseQuery = Invoice::query();

        if ($user->hasRole('client')) {
            $baseQuery->where('client_id', $user->id);
        } elseif ($user->company_id && ! $user->is_super_admin) {
            $baseQuery->where('company_id', $user->company_id);
        }

        // Summary KPI stats
        $stats = [
            'total_amount'   => (float) (clone $baseQuery)->sum('total'),
            'paid_amount'    => (float) (clone $baseQuery)->where('status', 'paid')->sum('total'),
            'pending_amount' => (float) (clone $baseQuery)->whereIn('status', ['sent', 'draft'])->sum('total'),
            'overdue_amount' => (float) (clone $baseQuery)->where('status', 'overdue')->sum('total'),
            'total_count'    => (clone $baseQuery)->count(),
            'paid_count'     => (clone $baseQuery)->where('status', 'paid')->count(),
            'pending_count'  => (clone $baseQuery)->whereIn('status', ['sent', 'draft'])->count(),
            'overdue_count'  => (clone $baseQuery)->where('status', 'overdue')->count(),
        ];

        $query = (clone $baseQuery)->with(['project:id,slug,name', 'client:id,name,email,avatar'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->search, function ($q) use ($request) {
                $term = $request->search;
                $q->where(function ($sub) use ($term) {
                    $sub->where('invoice_number', 'like', "%{$term}%")
                        ->orWhereHas('client', fn($c) => $c->where('name', 'like', "%{$term}%"))
                        ->orWhereHas('project', fn($p) => $p->where('name', 'like', "%{$term}%"));
                });
            });

        $invoices = $query->latest()->paginate($this->perPage($request))->withQueryString();

        return view('invoices.index', compact('invoices', 'stats'));
    }

    public function create(Request $request)
    {
        $user = auth()->user();
        $companies = $user->is_super_admin ? Company::orderBy('name')->get() : $user->accessibleCompanies();
        $companyIds = $companies->pluck('id');

        // Global scope Project/User cuma tahu company_id utama, padahal admin bisa
        // punya akses ke beberapa company (lihat User::accessibleCompanies()) —
        // di-bypass supaya dropdown proyek/client ikut semua company yang bisa diakses.
        $projects = Project::withoutGlobalScope('company')
            ->where('status', 'active')
            ->when(! $user->is_super_admin, fn($q) => $q->whereIn('company_id', $companyIds))
            ->with('client')
            ->get();

        $clients = User::role('client')
            ->where('is_active', true)
            ->when(! $user->is_super_admin, fn($q) => $q->whereIn('company_id', $companyIds))
            ->get();

        // Dibuka dari tab Finance project: ?project_id=...
        $presetProject = $projects->firstWhere('id', (int) $request->query('project_id'));

        return view('invoices.create', compact('projects', 'clients', 'companies', 'presetProject'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $accessibleCompanyIds = $user->is_super_admin ? null : $user->accessibleCompanies()->pluck('id');

        $request->validate([
            'invoice_type'            => 'required|in:project,internal',
            'company_id'              => 'nullable|exists:companies,id',
            'project_id'              => 'required_if:invoice_type,project|nullable|exists:projects,id',
            'client_id'               => 'required|exists:users,id',
            'issue_date'              => 'required|date',
            'due_date'                => 'required|date|after_or_equal:issue_date',
            'attachment'              => 'nullable|file|max:10240', // 10MB
            'items'                   => 'required|array|min:1',
            'items.*.description'     => 'required|string',
            'items.*.quantity'        => 'required|numeric|min:0',
            'items.*.unit_price'      => 'required|numeric|min:0',
        ]);

        if ($accessibleCompanyIds !== null && $request->company_id && ! $accessibleCompanyIds->contains((int) $request->company_id)) {
            abort(403);
        }

        $attachmentPath = $request->hasFile('attachment')
            ? $request->file('attachment')->store('invoice-attachments', 'public')
            : null;

        $invoice = Invoice::createDraft([
            ...$request->only('client_id', 'issue_date', 'due_date', 'notes'),
            'company_id' => $request->company_id,
            'project_id' => $request->invoice_type === 'project' ? $request->project_id : null,
            'attachment' => $attachmentPath,
            'tax'        => $request->get('tax', 0),
        ], $request->items);

        return redirect()->route('invoices.show', $invoice)->with('success', 'Invoice dibuat.');
    }

    public function show(Invoice $invoice)
    {
        abort_if(auth()->user()->hasRole('client') && $invoice->client_id !== auth()->id(), 403);

        $invoice->load(['project', 'client', 'items']);
        return view('invoices.show', compact('invoice'));
    }

    public function send(Request $request, Invoice $invoice)
    {
        $invoice->update(['status' => 'sent']);
        $this->notifier->send($invoice->client_id, 'invoice_sent', 'Invoice Baru', "Invoice {$invoice->invoice_number} telah diterbitkan. Jatuh tempo: {$invoice->due_date->format('d M Y')}", ['invoice_id' => $invoice->id]);
        return back()->with('success', 'Invoice dikirim ke client.');
    }

    public function markPaid(Invoice $invoice)
    {
        $invoice->markAsPaid(auth()->user());

        return back()->with('success', $invoice->budgetEntry()->exists()
            ? 'Invoice ditandai lunas dan tercatat sebagai pemasukan di Finance proyek.'
            : 'Invoice ditandai lunas.');
    }

    public function downloadPdf(Invoice $invoice)
    {
        abort_if(auth()->user()->hasRole('client') && $invoice->client_id !== auth()->id(), 403);

        $invoice->load(['project', 'client', 'items']);
        $pdf = Pdf::loadView('invoices.pdf', compact('invoice'));
        return $pdf->download("invoice-{$invoice->invoice_number}.pdf");
    }
}
