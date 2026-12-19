<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    protected $fillable = [
        'slug', 'type', 'name', 'description', 'tagline',
        'price', 'price_yearly', 'price_display', 'price_period', 'duration_days', 'min_users', 'max_users',
        'max_workspaces', 'max_projects', 'storage_label', 'has_android', 'has_ios', 'support_label',
        'is_active', 'is_popular', 'cta_label', 'cta_type', 'sort_order',
        'icon', 'color', 'fitur_text', 'hris_feature',
        'company_id', 'addon_monthly', 'addon_yearly', 'custom_pricing',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'is_popular' => 'boolean',
        'price'      => 'integer',
        'addon_monthly'  => 'integer',
        'addon_yearly'   => 'integer',
        'custom_pricing' => 'array',
        'max_users'  => 'integer',
        'price_yearly'   => 'integer',
        'min_users'      => 'integer',
        'max_workspaces' => 'integer',
        'max_projects'   => 'integer',
        'has_android'    => 'boolean',
        'has_ios'        => 'boolean',
    ];

    /** Bulan per siklus tagihan. */
    public const CYCLE_MONTHS = ['monthly' => 1, 'yearly' => 12];

    public function users()
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function features()
    {
        return $this->hasMany(PackageFeature::class)->orderBy('sort_order');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeTiers($query)
    {
        return $query->where('type', 'tier');
    }

    public function priceDisplay(): string
    {
        if ($this->price_display) {
            return $this->price_display;
        }

        return $this->price === null ? 'Custom' : 'Rp ' . number_format($this->price, 0, ',', '.');
    }

    public function maxUsersDisplay(): string
    {
        return $this->max_users === null ? 'Custom' : (string) $this->max_users;
    }

    /** Harga per user per bulan untuk siklus tagihan (monthly | yearly). */
    public function pricePerUser(string $cycle = 'monthly'): int
    {
        return (int) ($cycle === 'yearly' ? ($this->price_yearly ?? $this->price) : $this->price);
    }

    /** Subtotal (sebelum PPN) = (harga per user × jumlah user + biaya tambahan) × bulan dalam siklus. */
    public function subtotalFor(int $users, string $cycle = 'monthly'): int
    {
        return ($this->pricePerUser($cycle) * $users + $this->addonPerMonth($cycle)) * (self::CYCLE_MONTHS[$cycle] ?? 1);
    }

    /** Biaya tambahan per bulan (paket custom: storage & project di atas yang termasuk). */
    public function addonPerMonth(string $cycle = 'monthly'): int
    {
        return (int) ($cycle === 'yearly' ? ($this->addon_yearly ?? $this->addon_monthly) : $this->addon_monthly);
    }

    // ── Paket Custom ─────────────────────────────────────────────────────────
    // Template (slug "custom", type "custom") menyimpan tarif; tiap perusahaan yang memilih
    // Custom mendapat paket tier privat (company_id) dengan kuota & biaya tambahannya sendiri.

    public const CUSTOM_STORAGE_STEPS = [15, 20, 30, 50, 75, 100, 150, 200, 300, 500, 750, 1024];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public static function customTemplate(): ?self
    {
        return static::where('type', 'custom')->where('slug', 'custom')->first();
    }

    public function isPrivateCustom(): bool
    {
        return $this->company_id !== null;
    }

    /** Tarif custom (dari template) dengan nilai default. */
    public function customRates(): array
    {
        return ($this->custom_pricing ?? []) + [
            'per_gb' => 1500, 'per_project' => 5000, 'unlimited_projects' => 250000,
            'max_storage_gb' => 1024, 'max_projects' => 200,
        ];
    }

    public function includedStorageGb(): int
    {
        return (int) (self::storageLabelToGb($this->storage_label) ?? 15);
    }

    public function customStorageSteps(): array
    {
        $min = $this->includedStorageGb();
        $max = (int) $this->customRates()['max_storage_gb'];
        $steps = array_values(array_filter(self::CUSTOM_STORAGE_STEPS, fn ($gb) => $gb > $min && $gb <= $max));

        return [$min, ...$steps];
    }

    /**
     * Biaya tambahan per bulan untuk pilihan custom (dihitung dari template).
     * @return array{storage:int, projects:int, monthly:int, yearly:int}
     */
    public function customAddon(int $storageGb, ?int $projects): array
    {
        $r        = $this->customRates();
        $storage  = max(0, $storageGb - $this->includedStorageGb()) * (int) $r['per_gb'];
        $project  = $projects === null
            ? (int) $r['unlimited_projects']
            : max(0, $projects - (int) $this->max_projects) * (int) $r['per_project'];
        $monthly  = $storage + $project;
        // Tahunan: diskon tambahan sama dengan diskon harga per user tahunan.
        $ratio    = $this->price && $this->price_yearly ? $this->price_yearly / $this->price : 1;

        return ['storage' => $storage, 'projects' => $project, 'monthly' => $monthly, 'yearly' => (int) round($monthly * $ratio)];
    }

    /** Buat / perbarui paket tier privat perusahaan dari pilihan custom. */
    public function makeCompanyCustomPackage(int $companyId, int $storageGb, ?int $projects): self
    {
        $addon = $this->customAddon($storageGb, $projects);

        // Satu paket per konfigurasi: paket yang sedang dipakai (sudah dibayar) tidak ikut berubah kuotanya
        // saat perusahaan memilih konfigurasi lain; paket baru dipasang setelah order lunas (notifikasi DOKU).
        $package = static::firstOrNew(['slug' => 'custom-' . $companyId . '-' . $storageGb . 'g-' . ($projects ?? 'unl') . 'p']);
        $package->fill([
            'type'           => 'tier',
            'company_id'     => $companyId,
            'name'           => 'Custom',
            'tagline'        => 'Paket custom perusahaan.',
            'description'    => $this->description,
            'price'          => $this->price,
            'price_yearly'   => $this->price_yearly,
            'addon_monthly'  => $addon['monthly'],
            'addon_yearly'   => $addon['yearly'],
            'duration_days'  => $this->duration_days ?: 30,
            'min_users'      => $this->min_users,
            'max_users'      => $this->max_users,
            'max_workspaces' => null,
            'max_projects'   => $projects,
            'storage_label'  => self::gbLabel($storageGb),
            'has_android'    => $this->has_android,
            'has_ios'        => $this->has_ios,
            'support_label'  => $this->support_label,
            'is_active'      => false, // privat: tidak tampil di daftar paket publik
            'is_popular'     => false,
            'cta_label'      => 'Perpanjang',
            'cta_type'       => 'register',
            'sort_order'     => 900,
        ])->save();

        return $package;
    }

    /** Template Custom kalau aktif & berharga (card Custom di /daftar & /billing/renew). */
    public static function activeCustomTemplate(): ?self
    {
        $custom = static::customTemplate();

        return $custom && $custom->is_active && $custom->price > 0 ? $custom : null;
    }

    /** Data template untuk slider & hitungan harga di browser (rumus sama dengan customAddon()). */
    public function customClientData(): array
    {
        return [
            'price'             => (int) $this->price,
            'price_yearly'      => $this->pricePerUser('yearly'),
            'min'               => (int) $this->min_users,
            'max'               => (int) $this->max_users,
            'storage_steps'     => $this->customStorageSteps(),
            'included_gb'       => $this->includedStorageGb(),
            'included_projects' => (int) $this->max_projects,
        ] + collect($this->customRates())->only(['per_gb', 'per_project', 'unlimited_projects', 'max_projects'])->all();
    }

    /** Paket custom privat yang sedang dipakai perusahaan pendaftar ini (null kalau bukan custom). */
    public static function currentCustomFor(?User $registrant): ?self
    {
        return $registrant?->packages()->where('type', 'tier')->whereNotNull('packages.company_id')->first();
    }

    /** Paket bisa di-checkout oleh perusahaan ini (paket publik aktif, atau paket custom miliknya). */
    public function purchasableBy(?int $companyId): bool
    {
        return $this->type === 'tier' && $this->price > 0
            && ($this->company_id ? $this->company_id === $companyId : $this->is_active);
    }

    public static function gbLabel(int $gb): string
    {
        return $gb >= 1024 && $gb % 1024 === 0 ? ($gb / 1024) . ' TB' : $gb . ' GB';
    }

    public static function storageLabelToGb(?string $label): ?float
    {
        if (! preg_match('/([\d.,]+)\s*(MB|GB|TB)/i', (string) $label, $m)) {
            return null;
        }
        $n = (float) str_replace(',', '.', $m[1]);

        return match (strtoupper($m[2])) { 'MB' => $n / 1024, 'TB' => $n * 1024, default => $n };
    }

    public function durationDaysFor(string $cycle = 'monthly'): int
    {
        return $cycle === 'yearly' ? 365 : ($this->duration_days ?: 30);
    }

    /** Jumlah user yang sah untuk paket ini (dipaksa ke rentang min–max). */
    public function clampUsers(?int $users): int
    {
        $users = max((int) $users, $this->min_users ?? 1);

        return $this->max_users ? min($users, $this->max_users) : $users;
    }

    /** "9 – 19", "≤ 8", "≥ 200" */
    public function usersRangeDisplay(): string
    {
        if (! $this->max_users) {
            return '≥ ' . ($this->min_users ?? 1);
        }

        return ($this->min_users ?? 1) <= 1 ? '≤ ' . $this->max_users : $this->min_users . ' – ' . $this->max_users;
    }

    /**
     * Rincian harga satu order: harga per user × user × bulan → potong promo terbaik → + PPN.
     * 'subtotal' = setelah promo (dasar PPN, dipakai order & DOKU), 'gross' = sebelum promo.
     * Tanpa $companyId hanya promo untuk semua perusahaan yang berlaku (mis. landing / daftar).
     * $promoCode = kode promo yang diketik user (promo ber-kode hanya berlaku kalau kodenya cocok).
     */
    public function quote(?int $users = null, string $cycle = 'monthly', ?int $companyId = null, ?string $promoCode = null): array
    {
        $cycle    = array_key_exists($cycle, self::CYCLE_MONTHS) ? $cycle : 'monthly';
        $users    = $this->clampUsers($users);
        $gross    = $this->subtotalFor($users, $cycle);
        $promo    = Promo::bestFor($gross, $companyId, null, $promoCode);
        $discount = $promo?->discountFor($gross) ?? 0;

        return [
            'users'          => $users,
            'cycle'          => $cycle,
            'months'         => self::CYCLE_MONTHS[$cycle],
            'price_per_user' => $this->pricePerUser($cycle),
            'users_subtotal' => $this->pricePerUser($cycle) * $users * self::CYCLE_MONTHS[$cycle],
            'addon'          => $this->addonPerMonth($cycle) * self::CYCLE_MONTHS[$cycle],
            'gross'          => $gross,
            'promo'          => $promo,
            'promo_code'     => Promo::normalizeCode($promoCode),
            'discount'       => $discount,
            'duration_days'  => $this->durationDaysFor($cycle),
        ] + PpnRate::breakdown($gross - $discount);
    }

    /** Persen hemat tagihan tahunan dibanding bulanan (mis. 30), 0 kalau tidak ada. */
    public function yearlySavingPercent(): int
    {
        if (! $this->price || ! $this->price_yearly || $this->price_yearly >= $this->price) {
            return 0;
        }

        return (int) round((1 - $this->price_yearly / $this->price) * 100);
    }

    // ── Kuota paket (dari kolom paket di Superadmin → Paket, bukan teks fitur) ──

    /** "1 – 8 user", "9 – 49 user", "200+ user" */
    public function usersQuotaLabel(): string
    {
        $min = $this->min_users ?? 1;

        return $this->max_users ? "{$min} – {$this->max_users} user" : "{$min}+ user";
    }

    /** "3 project" / "Unlimited" */
    public function projectsQuotaLabel(): string
    {
        return $this->max_projects === null ? 'Unlimited' : number_format($this->max_projects, 0, ',', '.') . ' project';
    }

    /** "2 GB" / "Custom" */
    public function storageQuotaLabel(): string
    {
        return trim((string) $this->storage_label) ?: 'Custom';
    }

    /**
     * [['key' => 'users', 'label' => 'User', 'value' => '9 – 49 user', 'short' => '9 – 49'], ...]
     * 'short' = angka saja, untuk tampilan yang labelnya sudah tertulis.
     */
    public function quotaItems(): array
    {
        $min = $this->min_users ?? 1;

        return [
            ['key' => 'users',    'label' => 'User',    'value' => $this->usersQuotaLabel(),
                'short' => $this->max_users ? "{$min} – {$this->max_users}" : "{$min}+"],
            ['key' => 'projects', 'label' => 'Project', 'value' => $this->projectsQuotaLabel(),
                'short' => $this->max_projects === null ? 'Unlimited' : number_format($this->max_projects, 0, ',', '.')],
            ['key' => 'storage',  'label' => 'Storage', 'value' => $this->storageQuotaLabel(), 'short' => $this->storageQuotaLabel()],
        ];
    }

    /** Fitur paket selain kuota user/project/storage (kuota sudah tampil lewat quotaItems()). Label workspace sudah tidak dipakai di pricing. */
    public function extraFeatures()
    {
        return $this->features->reject(fn ($f) => preg_match('/\b(user|project|storage|workspace)\b/i', (string) $f->label))->values();
    }

    /**
     * Fitur tambahan sebagai satu kalimat untuk teks ringkas, mis.
     * "Web, iOS & Android, AI, unlimited task, sprint & milestone, dan dedicated support + SLA".
     */
    public function extraFeaturesSentence(): string
    {
        $items = $this->extraFeatures()->pluck('label')->map(fn ($l) => self::lowerLabel($l))->values();

        return $items->count() > 1
            ? $items->slice(0, -1)->implode(', ') . ', dan ' . $items->last()
            : (string) $items->first();
    }

    /**
     * Huruf pertama label dikecilkan supaya enak dibaca di tengah kalimat ("Dedicated support" → "dedicated support"),
     * kecuali nama/singkatan ("Web", "AI", "iOS", "Flovig").
     */
    public static function lowerLabel(string $label): string
    {
        $first = strtok($label, ' ,');

        return preg_match('/^[A-Z][a-z]+$/', (string) $first) && ! in_array($first, ['Web', 'Flovig'], true)
            ? lcfirst($label)
            : $label;
    }

    public static function rupiah(?int $value): string
    {
        return 'Rp ' . number_format((int) $value, 0, ',', '.');
    }

    public static function limitDisplay(?int $value): string
    {
        return $value === null ? 'Unlimited' : number_format($value, 0, ',', '.');
    }
}
