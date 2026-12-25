<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Project extends Model
{
    use LogsActivity, SoftDeletes;

    protected $fillable = [
        'company_id', 'name', 'slug', 'description', 'client_id', 'manager_id',
        'status', 'start_date', 'end_date', 'budget', 'budget_alert_threshold', 'progress', 'images',
        'github_repo_url', 'github_token', 'slack_webhook_url', 'discord_webhook_url',
        'google_meet_enabled', 'meeting_auto_create', 'meeting_default_time', 'meeting_default_duration_minutes',
        'google_event_id', 'google_meet_link', 'meeting_starts_at',
    ];

    protected $hidden = [
        'github_token', 'slack_webhook_url', 'discord_webhook_url',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getRouteKey()
    {
        return $this->slug ?: ($this->id ?: parent::getRouteKey());
    }

    public function resolveRouteBinding($value, $field = null)
    {
        $field = $field ?? $this->getRouteKeyName();

        return $this->where($field, $value)
            ->orWhere('id', is_numeric($value) ? (int) $value : 0)
            ->first() ?? abort(404);
    }

    protected static function booted(): void
    {
        // Auto-filter per tenant; super admin bypass
        static::addGlobalScope('company', function (Builder $builder) {
            if (auth()->check() && ! auth()->user()->is_super_admin && $cid = auth()->user()->company_id) {
                $builder->where('projects.company_id', $cid);
            }
        });

        // Auto-fill company_id saat create
        static::creating(function (Project $project) {
            if (! $project->company_id && auth()->check() && auth()->user()->company_id) {
                $project->company_id = auth()->user()->company_id;
            }
        });

        // Auto-generate unique slug
        static::saving(function (Project $project) {
            if (empty($project->slug) || ($project->isDirty('name') && ! $project->isDirty('slug'))) {
                $base = \Illuminate\Support\Str::slug($project->name) ?: 'project';
                $slug = $base;
                $counter = 1;
                while (static::withoutGlobalScopes()->where('slug', $slug)->where('id', '!=', $project->id ?? 0)->exists()) {
                    $slug = "{$base}-{$counter}";
                    $counter++;
                }
                $project->slug = $slug;
            }
        });

        // Lead proyek (manager_id) otomatis jadi anggota tim saat proyek dibuat.
        // Kalau lead diganti, lead lama dikeluarkan dari tim & diganti lead baru.
        static::saved(function (Project $project) {
            // Saat event "saved", original belum di-sync: isinya lead sebelum
            // disimpan (null kalau proyek baru dibuat).
            $oldLead = $project->getOriginal('manager_id');
            if ($oldLead == $project->manager_id) {
                return;
            }

            if ($oldLead) {
                ProjectMember::where('project_id', $project->id)->where('user_id', $oldLead)->delete();
            }

            if ($project->manager_id) {
                ProjectMember::firstOrCreate(['project_id' => $project->id, 'user_id' => $project->manager_id]);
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
            'start_date' => 'date',
            'end_date' => 'date',
            'budget' => 'decimal:2',
            'github_token' => 'encrypted',
            'slack_webhook_url' => 'encrypted',
            'discord_webhook_url' => 'encrypted',
            'google_meet_enabled' => 'boolean',
            'meeting_auto_create' => 'boolean',
            'meeting_default_duration_minutes' => 'integer',
            'meeting_starts_at' => 'datetime',
            'images' => 'array',
            'archived_at' => 'datetime',
        ];
    }

    // ── Arsip ──────────────────────────────────────────────────────────────
    // Project tidak bisa dihapus, hanya diarsipkan. Project arsip tetap dihitung
    // ke limit project paket (PlanLimits::projectCount menghitung semua yang belum dihapus).

    public function archivedBy()
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function scopeArchived($query)
    {
        return $query->whereNotNull('archived_at');
    }

    public function scopeNotArchived($query)
    {
        return $query->whereNull('archived_at');
    }

    public function archive(?User $by = null): void
    {
        $this->forceFill(['archived_at' => now(), 'archived_by' => $by?->id])->save();
    }

    public function unarchive(): void
    {
        $this->forceFill(['archived_at' => null, 'archived_by' => null])->save();
    }

    /** Max jumlah foto/logo proyek yang boleh diunggah (lihat ProjectWebController::store/update). */
    public const MAX_IMAGES = 4;

    public function imageUrls(): array
    {
        return collect($this->images ?? [])
            ->filter(fn ($path) => ! empty($path))
            ->map(fn ($path) => \Illuminate\Support\Facades\Storage::disk('public')->url($path))
            ->values()
            ->all();
    }

    public function logoUrl(): ?string
    {
        $urls = $this->imageUrls();

        return ! empty($urls) ? $urls[0] : null;
    }

    public function hasGithubIntegration(): bool
    {
        return ! empty($this->github_repo_url) && ! empty($this->github_token);
    }

    public function hasMeetingEnabled(): bool
    {
        return (bool) $this->google_meet_enabled;
    }

    public function hasSlackIntegration(): bool
    {
        return ! empty($this->slack_webhook_url);
    }

    public function hasDiscordIntegration(): bool
    {
        return ! empty($this->discord_webhook_url);
    }

    /**
     * Parse "owner/repo" dari berbagai format URL GitHub yang dimasukkan user.
     */
    public function githubOwnerRepo(): ?string
    {
        if (! $this->github_repo_url) {
            return null;
        }

        $path = trim(parse_url($this->github_repo_url, PHP_URL_PATH) ?? $this->github_repo_url, '/');
        $path = preg_replace('/\.git$/', '', $path);
        $parts = explode('/', $path);

        return count($parts) >= 2 ? "{$parts[0]}/{$parts[1]}" : null;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->useLogName('project');
    }

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function members()
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function milestones()
    {
        return $this->hasMany(Milestone::class);
    }

    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    public function boardColumns()
    {
        return $this->hasMany(BoardColumn::class)->orderBy('sort_order');
    }

    public function labels()
    {
        return $this->hasMany(Label::class);
    }

    public function statuses()
    {
        return $this->hasMany(ProjectStatus::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Get all task statuses for this project (default 5 + custom).
     */
    public function getProjectStatuses(): \Illuminate\Support\Collection
    {
        $customs = $this->statuses()->get();
        $defaults = collect(ProjectStatus::$defaultStatuses)->map(function ($d, $i) {
            return (object) [
                'id' => null,
                'name' => $d['name'],
                'color' => $d['color'],
                'sort_order' => $i,
                'is_default' => true,
            ];
        });

        if ($customs->isEmpty()) {
            return $defaults;
        }

        $customNames = $customs->pluck('name')->map(fn($n) => strtolower($n))->all();
        $merged = $defaults->filter(fn($d) => !in_array(strtolower($d->name), $customNames))->values();

        return $merged->concat($customs->map(fn($c) => (object) [
            'id' => $c->id,
            'name' => $c->name,
            'color' => $c->color,
            'sort_order' => $c->sort_order,
            'is_default' => in_array(strtolower($c->name), ['in progress', 'on hold', 'review', 'qa', 'completed']),
        ]))->values();
    }

    public function tickets()
    {
        return $this->hasMany(BugTicket::class);
    }

    public function customerRequests()
    {
        return $this->hasMany(CustomerRequest::class);
    }

    public function campaigns()
    {
        return $this->hasMany(Campaign::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function kbArticles()
    {
        return $this->hasMany(KbArticle::class);
    }

    public function slaPolicies()
    {
        return $this->hasMany(SlaPolicy::class);
    }

    public function sprints()
    {
        return $this->hasMany(Sprint::class);
    }

    public function files()
    {
        return $this->hasMany(ProjectFile::class);
    }

    public function folders()
    {
        return $this->hasMany(ProjectFolder::class);
    }

    public function risks()
    {
        return $this->hasMany(Risk::class);
    }

    public function budgetEntries()
    {
        return $this->hasMany(BudgetEntry::class);
    }

    public function portalTokens()
    {
        return $this->hasMany(ClientPortalToken::class);
    }

    public function recurringTasks()
    {
        return $this->hasMany(RecurringTaskDefinition::class);
    }

    public function messages()
    {
        return $this->hasMany(ProjectMessage::class);
    }

    public function totalExpenses(): float
    {
        return (float) $this->budgetEntries()->where('type', 'expense')->sum('amount');
    }

    public function totalIncome(): float
    {
        return (float) $this->budgetEntries()->where('type', 'income')->sum('amount');
    }

    /**
     * Ringkasan keuangan project, dipakai tab Budget & API.
     * Sisa anggaran dan arus kas sengaja dipisah: pemasukan dari client bukan
     * tambahan anggaran, jadi tidak boleh ikut dihitung di 'balance'.
     */
    public function budgetSummary(): array
    {
        $expenses = $this->totalExpenses();
        $income = $this->totalIncome();

        return [
            'budget' => (float) $this->budget,
            'expenses' => $expenses,
            'income' => $income,
            'balance' => (float) $this->budget - $expenses,
            'cash_flow' => $income - $expenses,
            // Sebelum pajak, supaya sebanding dengan pemasukan yang nanti tercatat.
            'outstanding' => (float) $this->invoices()->whereIn('status', ['sent', 'overdue'])->sum('subtotal'),
            'percent' => $this->budgetUsedPercent(),
        ];
    }

    public function budgetUsedPercent(): float
    {
        if (! $this->budget || $this->budget <= 0) {
            return 0;
        }

        return min(100, round($this->totalExpenses() / $this->budget * 100, 1));
    }
}
