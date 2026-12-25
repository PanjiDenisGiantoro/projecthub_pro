<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class BudgetEntry extends Model
{
    protected $fillable = [
        'project_id', 'invoice_id', 'batch_id', 'label', 'type', 'category', 'description',
        'amount', 'entry_date', 'reference', 'created_by',
        'attachment_path', 'attachment_name', 'attachment_size',
    ];

    /** Lampiran berisi data keuangan, jadi disimpan di disk privat dan hanya dibuka lewat route budget.attachment. */
    public const ATTACHMENT_DISK = 'local';

    protected static function booted(): void
    {
        static::deleted(function (BudgetEntry $entry) {
            if ($entry->attachment_path) {
                Storage::disk(self::ATTACHMENT_DISK)->delete($entry->attachment_path);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'entry_date' => 'date',
        ];
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    /** Terisi kalau entri ini dicatat otomatis dari invoice yang lunas. */
    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
