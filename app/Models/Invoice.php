<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class Invoice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'company_id', 'project_id', 'client_id', 'invoice_number', 'status',
        'issue_date', 'due_date', 'subtotal', 'tax', 'total', 'paid_at', 'notes', 'attachment',
    ];

    protected static function booted(): void
    {
        // Auto-filter per tenant; super admin bypass (sama seperti Project::booted()).
        static::addGlobalScope('company', function (Builder $builder) {
            if (auth()->check() && ! auth()->user()->is_super_admin && $cid = auth()->user()->company_id) {
                $builder->where('invoices.company_id', $cid);
            }
        });

        static::creating(function (Invoice $invoice) {
            if (! $invoice->company_id && auth()->check() && auth()->user()->company_id) {
                $invoice->company_id = auth()->user()->company_id;
            }
        });
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function project()
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function attachmentUrl(): ?string
    {
        return $this->attachment ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->attachment) : null;
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function budgetEntry()
    {
        return $this->hasOne(BudgetEntry::class);
    }

    /**
     * Tandai lunas dan catat pemasukannya di Budget project (nilai sebelum pajak).
     * Aman dipanggil berulang: satu invoice hanya punya satu entri.
     */
    public function markAsPaid(?User $by = null): void
    {
        DB::transaction(function () use ($by) {
            $invoice = static::withoutGlobalScopes()->lockForUpdate()->findOrFail($this->id);
            if ($invoice->status === 'paid') {
                return;
            }

            $invoice->update(['status' => 'paid', 'paid_at' => now()]);

            $invoice->recordIncome($by);
        });

        $this->refresh();
    }

    /**
     * Catat invoice lunas sebagai pemasukan di Budget project. Kalau $existing diisi, pemasukan
     * manual itu yang ditautkan. False kalau tidak perlu/tidak bisa dicatat.
     */
    public function recordIncome(?User $by = null, ?BudgetEntry $existing = null): bool
    {
        return DB::transaction(function () use ($by, $existing) {
            $invoice = static::withoutGlobalScopes()->lockForUpdate()->findOrFail($this->id);
            if ($invoice->status !== 'paid' || ! $invoice->project_id || $invoice->subtotal <= 0 || $invoice->budgetEntry()->exists()) {
                return false;
            }

            // Pemasukan yang sudah dicatat manual untuk nomor invoice ini ditautkan, bukan digandakan.
            $manual = $existing ?? BudgetEntry::where('project_id', $invoice->project_id)
                ->where('type', 'income')
                ->whereNull('invoice_id')
                ->where('reference', $invoice->invoice_number)
                ->first();

            if ($manual) {
                return $manual->update(['invoice_id' => $invoice->id]);
            }

            BudgetEntry::create([
                'project_id' => $invoice->project_id,
                'invoice_id' => $invoice->id,
                'type' => 'income',
                'category' => 'Pembayaran Invoice',
                'description' => "Pembayaran invoice {$invoice->invoice_number}",
                'amount' => $invoice->subtotal,
                'entry_date' => $invoice->paid_at ?? $invoice->issue_date,
                'reference' => $invoice->invoice_number,
                'created_by' => $by?->id,
            ]);

            return true;
        });
    }

    public function recalculate(): void
    {
        $subtotal = $this->items()->sum('total');
        $this->subtotal = $subtotal;
        $this->total = $subtotal + ($subtotal * $this->tax / 100);
        $this->save();
    }

    /**
     * Buat invoice draft beserta item-nya.
     *
     * lockForUpdate() di generateNumber() cuma efektif di dalam transaction. Attempt ke-3 di
     * DB::transaction() bikin Laravel otomatis retry kalau kena deadlock MySQL. Retry manual di
     * luar jaga-jaga kalau race tetap kejadian pas invoice pertama bulan itu (belum ada baris
     * buat di-lock, jadi bisa kena duplicate-key bukan deadlock).
     *
     * @param  array<int, array{description: string, quantity: numeric, unit_price: numeric}>  $items
     */
    public static function createDraft(array $attributes, array $items): self
    {
        $maxAttempts = 3;
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($attributes, $items) {
                    $invoice = static::create([
                        ...$attributes,
                        'invoice_number' => static::generateNumber(),
                        'status'         => 'draft',
                        'subtotal'       => 0,
                        'total'          => 0,
                    ]);

                    foreach ($items as $item) {
                        $invoice->items()->create([...$item, 'total' => $item['quantity'] * $item['unit_price']]);
                    }

                    $invoice->recalculate();

                    return $invoice;
                }, 3);
            } catch (QueryException $e) {
                $isDuplicateNumber = $e->errorInfo[1] === 1062 && str_contains($e->getMessage(), 'invoice_number');
                if (! $isDuplicateNumber || $attempt >= $maxAttempts) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Harus dipanggil di dalam DB::transaction() supaya lockForUpdate() benar-benar
     * menyerialisasi request yang bersamaan (mencegah dua invoice dapat nomor sama).
     */
    public static function generateNumber(): string
    {
        $prefix = 'INV-' . now()->format('Ym') . '-';

        // Nomor invoice unik untuk seluruh sistem, jadi hitung lintas perusahaan juga.
        $last = static::withoutGlobalScope('company')->withTrashed()
            ->where('invoice_number', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('invoice_number')
            ->first();

        $seq = $last ? ((int) substr($last->invoice_number, -4) + 1) : 1;

        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}
