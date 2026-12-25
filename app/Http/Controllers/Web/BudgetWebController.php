<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Concerns\HasPerPage;
use App\Http\Controllers\Controller;
use App\Models\BudgetEntry;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BudgetWebController extends Controller
{
    use HasPerPage;

    public const MAX_ENTRIES = 20; // samakan dengan max_file_uploads PHP
    public const MAX_FILE_KB = 10240;
    public const MAX_TOTAL_KB = 51200; // di bawah post_max_size PHP (55 MB)
    public const ATTACHMENT_TYPES = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx'];

    /** URL lama (/budget & /budget/all) — sekarang tab Finance di detail project. */
    public function index(Request $request, Project $project)
    {
        $query = http_build_query($request->query());

        return redirect()->to(route('projects.tab', [$project, 'finance']) . ($query ? "?{$query}" : ''));
    }

    /** Data keuangan project (dipakai tab Finance di ProjectWebController::show). */
    public static function pageData(Request $request, Project $project): array
    {
        // Breakdown per kategori butuh seluruh entri, bukan cuma satu halaman.
        $allEntries = $project->budgetEntries()->orderByDesc('entry_date')->orderByDesc('id')->get();
        $typeFilter = in_array($request->query('type'), ['income', 'expense'], true) ? $request->query('type') : '';
        $entries = $project->budgetEntries()->with('creator')
            ->when($typeFilter, fn ($q) => $q->where('type', $typeFilter))
            ->when($request->category, fn ($q) => $q->where('category', $request->category))
            ->when($request->label, fn ($q) => $q->where('label', $request->label))
            ->orderByDesc('entry_date')->orderByDesc('id')
            ->paginate((new static)->perPage($request))
            ->withQueryString();
        $summary = $project->budgetSummary();
        $byCategory = $allEntries->where('type', 'expense')
            ->groupBy('category')
            ->map(fn($g) => $g->sum('amount'))
            ->sortByDesc(fn($v) => $v);

        // Jumlah transaksi per kelompok simpan, untuk keterangan label di modal edit.
        $batchSizes = $allEntries->whereNotNull('batch_id')->countBy('batch_id');

        $user = $request->user();
        $canBill = self::canBill($user, $project);
        $billClients = $canBill ? self::billableClients($project)->orderBy('name')->get(['id', 'name', 'email']) : collect();
        // Client hanya melihat invoice miliknya yang sudah dikirim, bukan draft.
        $canSeeInvoices = $user->can('access invoices');
        $invoices = $canSeeInvoices
            ? $project->invoices()->with('client:id,name')
                ->when($user->hasRole('client'), fn ($q) => $q->where('client_id', $user->id)->where('status', '!=', 'draft'))
                ->latest('issue_date')->latest('id')->get()
            : collect();
        $section = $canSeeInvoices && $request->query('section') === 'invoices' ? 'invoices' : 'transactions';

        return compact('entries', 'summary', 'byCategory', 'typeFilter', 'batchSizes', 'canBill', 'billClients', 'canSeeInvoices', 'invoices', 'section');
    }

    /** Boleh menagih pemasukan ke client lewat invoice? Aturannya sama dengan halaman Create Invoice. */
    private static function canBill(User $user, Project $project): bool
    {
        return $project->status === 'active' && ! $user->hasRole('client') && $user->can('create invoice');
    }

    /** Client aktif di perusahaan project ini, ditambah client project itu sendiri. */
    private static function billableClients(Project $project)
    {
        return User::withoutGlobalScope('company')
            ->where('company_id', $project->company_id)
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->role('client')->where('is_active', true))
                ->orWhere('id', $project->client_id));
    }

    /**
     * Simpan satu atau beberapa transaksi sekaligus; semua tersimpan atau tidak sama sekali.
     * Kalau pemasukan ditagih ke client (bill_client), semua baris pemasukan menjadi satu invoice draft.
     * Pemasukannya baru tercatat di Budget saat invoice lunas (lihat Invoice::markAsPaid).
     */
    public function store(Request $request, Project $project)
    {
        abort_if($request->user()->hasRole('client'), 403);

        $billing = $request->boolean('bill_client');
        abort_if($billing && ! self::canBill($request->user(), $project), 403, 'You cannot create invoices for this project.');

        $data = $this->validateEntries($request, self::MAX_ENTRIES, $billing ? $this->billingRules($request, $project) : []);
        [$billed, $recorded] = collect($data['entries'])->partition(fn ($row) => $billing && $row['type'] === 'income');
        $label = $data['label'] ?? null;
        $batchId = (string) Str::uuid();

        $invoice = $this->savingFiles(function (callable $storeFile) use ($data, $project, $billed, $recorded, $label, $batchId) {
            foreach ($recorded as $row) {
                $file = $row['attachment'] ?? null;
                BudgetEntry::create([
                    ...Arr::except($row, ['attachment', 'remove_attachment']),
                    ...($file ? $this->attachmentColumns($file, $project, $storeFile) : []),
                    'project_id' => $project->id,
                    'batch_id' => $batchId,
                    'label' => $label,
                    'created_by' => auth()->id(),
                ]);
            }

            if ($billed->isEmpty()) {
                return null;
            }

            $file = $data['invoice_attachment'] ?? null;

            return Invoice::createDraft([
                'company_id' => $project->company_id,
                'project_id' => $project->id,
                'client_id' => $data['client_id'],
                'issue_date' => $data['issue_date'],
                'due_date' => $data['due_date'],
                'tax' => $data['tax'] ?? 0,
                'notes' => $label,
                // Folder & disk sama dengan lampiran invoice biasa (InvoiceWebController::store).
                'attachment' => $file ? $storeFile($file, 'invoice-attachments', 'public') : null,
            ], $billed->map(fn ($row) => [
                'description' => $row['description'],
                'quantity' => 1,
                'unit_price' => $row['amount'],
            ])->values()->all());
        });

        $count = $recorded->count();
        $message = match (true) {
            $count === 0 => '',
            $count === 1 => 'Transaction saved.',
            default => "{$count} transactions saved.",
        };
        if ($invoice) {
            $message = trim("{$message} Invoice {$invoice->invoice_number} created as a draft. Review it, then send it to the client.");
        }

        return $this->saved($request, $message, $invoice && $request->user()->can('access invoices') ? route('invoices.show', $invoice) : null);
    }

    /** Aturan data invoice. Baris yang ditagih cukup berisi deskripsi & nominal; sisanya diisi di sini. */
    private function billingRules(Request $request, Project $project): array
    {
        $rules = [
            'client_id' => ['required', Rule::in(self::billableClients($project)->pluck('id'))],
            'issue_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:issue_date',
            'tax' => 'nullable|numeric|min:0|max:100',
            'invoice_attachment' => $this->fileRule(),
        ];

        $entries = $request->input('entries');
        foreach (is_array($entries) ? $entries : [] as $i => $row) {
            if (is_array($row) && ($row['type'] ?? null) === 'income') {
                $entries[$i] = [...$row, 'category' => 'Pembayaran Invoice', 'entry_date' => now()->toDateString(), 'reference' => null];
                $rules["entries.{$i}.amount"] = 'gt:0';
            }
        }
        $request->merge(['entries' => $entries]);

        return $rules;
    }

    /** Ubah satu transaksi. Label milik kelompok, jadi ikut berubah di semua transaksi yang disimpan bersamanya. */
    public function update(Request $request, Project $project, BudgetEntry $budgetEntry)
    {
        abort_if($request->user()->hasRole('client'), 403);
        abort_unless($budgetEntry->project_id === $project->id, 404);
        abort_if($budgetEntry->invoice_id !== null, 403, 'This entry comes from a paid invoice and cannot be edited here.');

        $data = $this->validateEntries($request, 1);
        $row = $data['entries'][0];
        $file = $row['attachment'] ?? null;
        $label = $data['label'] ?? null;
        $oldPath = $budgetEntry->attachment_path;
        $dropOld = $oldPath && ($file || ! empty($row['remove_attachment']));

        $this->savingFiles(function (callable $storeFile) use ($row, $file, $label, $dropOld, $project, $budgetEntry) {
            $budgetEntry->update([
                ...Arr::except($row, ['attachment', 'remove_attachment']),
                ...($dropOld ? ['attachment_path' => null, 'attachment_name' => null, 'attachment_size' => null] : []),
                ...($file ? $this->attachmentColumns($file, $project, $storeFile) : []),
                'label' => $label,
            ]);

            if ($budgetEntry->batch_id) {
                $project->budgetEntries()->where('batch_id', $budgetEntry->batch_id)->update(['label' => $label]);
            }
        });

        if ($dropOld) {
            Storage::disk(BudgetEntry::ATTACHMENT_DISK)->delete($oldPath);
        }

        return $this->saved($request, 'Transaction updated.');
    }

    private function fileRule(): string
    {
        return 'nullable|file|max:' . self::MAX_FILE_KB . '|mimes:' . implode(',', self::ATTACHMENT_TYPES);
    }

    private function validateEntries(Request $request, int $max, array $extraRules = []): array
    {
        return $request->validate([
            'label' => 'nullable|string|max:100',
            'entries' => "required|list|min:1|max:{$max}",
            'entries.*.type' => 'required|in:income,expense',
            'entries.*.category' => 'required|string|max:100',
            'entries.*.description' => 'required|string|max:255',
            'entries.*.amount' => 'required|numeric|min:0|max:9999999999999.99',
            'entries.*.entry_date' => 'required|date',
            'entries.*.reference' => 'nullable|string|max:100',
            'entries.*.attachment' => $this->fileRule(),
            'entries.*.remove_attachment' => 'nullable|boolean',
            ...$extraRules,
        ], [], [
            'client_id' => 'client',
            'issue_date' => 'invoice date',
            'invoice_attachment' => 'attachment',
            'entries.*.type' => 'type',
            'entries.*.category' => 'category',
            'entries.*.description' => 'description',
            'entries.*.amount' => 'amount',
            'entries.*.entry_date' => 'date',
            'entries.*.reference' => 'reference',
            'entries.*.attachment' => 'attachment',
        ]);
    }

    /** Simpan lampiran transaksi di disk privat dan kembalikan isi kolomnya. */
    private function attachmentColumns(UploadedFile $file, Project $project, callable $storeFile): array
    {
        return [
            'attachment_path' => $storeFile($file, "budget-attachments/{$project->id}", BudgetEntry::ATTACHMENT_DISK),
            'attachment_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'attachment_size' => $file->getSize(),
        ];
    }

    /** Jalankan $save dalam transaksi DB; file yang terlanjur tersimpan dihapus lagi kalau gagal. */
    private function savingFiles(callable $save): mixed
    {
        $stored = [];
        $storeFile = function (UploadedFile $file, string $folder, string $disk) use (&$stored): string {
            $path = $file->store($folder, $disk);
            throw_unless($path, \RuntimeException::class, "Gagal menyimpan lampiran ke {$disk}:{$folder}.");
            $stored[] = [$disk, $path];

            return $path;
        };

        try {
            return DB::transaction(fn () => $save($storeFile));
        } catch (\Throwable $e) {
            foreach ($stored as [$disk, $path]) {
                Storage::disk($disk)->delete($path);
            }
            throw $e;
        }
    }

    private function saved(Request $request, string $message, ?string $redirect = null)
    {
        if ($request->expectsJson()) {
            $request->session()->flash('success', $message);

            return response()->json(['ok' => true, 'redirect' => $redirect]);
        }

        return ($redirect ? redirect()->to($redirect) : back())->with('success', $message);
    }

    /** Buka lampiran: PDF & gambar tampil di browser, sisanya diunduh. */
    public function attachment(Project $project, BudgetEntry $budgetEntry)
    {
        abort_unless($budgetEntry->project_id === $project->id && $budgetEntry->attachment_path, 404);

        $disk = Storage::disk(BudgetEntry::ATTACHMENT_DISK);
        abort_unless($disk->exists($budgetEntry->attachment_path), 404);

        $inline = in_array(strtolower(pathinfo($budgetEntry->attachment_path, PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true);

        return $disk->response(
            $budgetEntry->attachment_path,
            $budgetEntry->attachment_name,
            ['X-Content-Type-Options' => 'nosniff'],
            $inline ? 'inline' : 'attachment',
        );
    }

    public function destroy(Project $project, BudgetEntry $budgetEntry)
    {
        abort_unless($budgetEntry->project_id === $project->id, 404);

        if ($budgetEntry->invoice_id) {
            return back()->with('error', 'This entry comes from a paid invoice and cannot be deleted here.');
        }

        $budgetEntry->delete();
        return back()->with('success', 'Entri dihapus.');
    }

    public function updateThreshold(Request $request, Project $project)
    {
        $data = $request->validate(['budget_alert_threshold' => 'nullable|numeric|min:0|max:100']);
        $project->update(['budget_alert_threshold' => $data['budget_alert_threshold']]);
        return back()->with('success', 'Threshold notifikasi diperbarui.');
    }
}
