<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Promo extends Model
{
    protected $fillable = [
        'name', 'code', 'company_id', 'discount_type', 'discount_value', 'period_type', 'duration_value', 'duration_unit',
        'start_date', 'end_date', 'is_active', 'notes',
    ];

    protected $casts = [
        'discount_value' => 'float',
        'duration_value' => 'integer',
        'start_date'     => 'date',
        'end_date'       => 'date',
        'is_active'      => 'boolean',
    ];

    public const TYPES = ['percent' => 'Persen (%)', 'nominal' => 'Nominal (Rp)'];

    /**
     * date  = berlaku untuk semua selama tanggal mulai–berakhir.
     * usage = masa promo: tiap perusahaan dapat potongan selama durasi tsb sejak pertama kali
     *         membayar dengan promo ini; tanggal mulai–berakhir = kapan promo boleh mulai dipakai.
     */
    public const PERIOD_TYPES = ['date' => 'Tanggal tetap', 'usage' => 'Masa promo (sejak pertama dipakai)'];

    public const DURATION_UNITS = ['day' => 'Hari', 'month' => 'Bulan'];

    /** "promoakhirtahun " → "PROMOAKHIRTAHUN" */
    public static function normalizeCode(?string $code): ?string
    {
        $code = strtoupper(trim((string) $code));

        return $code === '' ? null : $code;
    }

    /** Cache tanggal mulai pakai per perusahaan: [companyId => Carbon|null]. */
    private array $claimedAtCache = [];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function orders()
    {
        return $this->hasMany(SubscriptionOrder::class);
    }

    public function isUsagePeriod(): bool
    {
        return $this->period_type === 'usage';
    }

    /** Promo aktif yang periodenya mencakup tanggal tsb, untuk semua perusahaan + (opsional) perusahaan tertentu. */
    public function scopeApplicable($query, ?int $companyId = null, ?CarbonInterface $date = null)
    {
        $day = ($date ?? now())->toDateString();

        return $query->where('is_active', true)
            ->whereDate('start_date', '<=', $day)
            ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $day))
            ->where(fn ($q) => $q->whereNull('company_id')->when($companyId, fn ($q) => $q->orWhere('company_id', $companyId)));
    }

    /** Waktu perusahaan pertama kali membayar order dengan promo ini (awal masa promo), null = belum pernah. */
    public function claimedAt(?int $companyId): ?Carbon
    {
        if (! $companyId) {
            return null;
        }

        if (! array_key_exists($companyId, $this->claimedAtCache)) {
            $paidAt = $this->orders()->where('company_id', $companyId)->where('status', 'paid')->min('paid_at');
            $this->claimedAtCache[$companyId] = $paidAt ? Carbon::parse($paidAt) : null;
        }

        return $this->claimedAtCache[$companyId];
    }

    /** Akhir masa promo untuk perusahaan yang sudah mulai memakai promo "masa promo". */
    public function usageEndsAt(?int $companyId): ?Carbon
    {
        $start = $this->isUsagePeriod() ? $this->claimedAt($companyId) : null;
        if (! $start) {
            return null;
        }

        return $this->duration_unit === 'month'
            ? $start->copy()->addMonthsNoOverflow($this->duration_value)
            : $start->copy()->addDays($this->duration_value);
    }

    /**
     * Apakah promo berlaku untuk perusahaan pada tanggal tsb.
     * Masa promo yang sudah dimulai tetap berlaku sampai durasinya habis walau tanggal berakhir lewat;
     * yang belum dimulai mengikuti tanggal mulai–berakhir.
     */
    public function isAvailableFor(?int $companyId, ?CarbonInterface $date = null): bool
    {
        $date ??= now();

        if (! $this->is_active || ($this->company_id && $this->company_id !== $companyId)) {
            return false;
        }

        if ($endsAt = $this->usageEndsAt($companyId)) {
            return $date->lt($endsAt);
        }

        $day = $date->copy()->startOfDay();

        return $this->start_date->lte($day) && (! $this->end_date || $this->end_date->gte($day));
    }

    /** "3 bulan" / "14 hari" */
    public function durationLabel(): ?string
    {
        if (! $this->isUsagePeriod() || ! $this->duration_value) {
            return null;
        }

        return $this->duration_value . ' ' . ($this->duration_unit === 'month' ? 'bulan' : 'hari');
    }

    /**
     * Promo dengan potongan terbesar untuk subtotal tsb (promo tidak digabung).
     * Tanpa $companyId hanya promo untuk semua perusahaan yang dipertimbangkan.
     * Promo ber-kode hanya ikut kalau $code cocok, atau kalau masa promonya sudah berjalan untuk perusahaan ini.
     */
    public static function bestFor(int $subtotal, ?int $companyId = null, ?CarbonInterface $date = null, ?string $code = null): ?self
    {
        $code = self::normalizeCode($code);

        if ($subtotal <= 0) {
            return null;
        }

        $day = ($date ?? now())->toDateString();

        // Kandidat: promo dalam periode tanggal + promo "masa promo" yang mungkin masih berjalan
        // untuk perusahaan ini walau tanggal berakhirnya sudah lewat.
        return static::where('is_active', true)
            ->where(fn ($q) => $q->whereNull('company_id')->when($companyId, fn ($q) => $q->orWhere('company_id', $companyId)))
            ->where(fn ($q) => $q->where(fn ($q) => $q->whereDate('start_date', '<=', $day)
                    ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $day)))
                ->when($companyId, fn ($q) => $q->orWhere('period_type', 'usage')))
            ->where(fn ($q) => $q->whereNull('code')
                ->when($code, fn ($q) => $q->orWhere('code', $code))
                ->when($companyId, fn ($q) => $q->orWhere('period_type', 'usage')))
            ->get()
            ->filter(fn (self $p) => $p->isAvailableFor($companyId, $date)
                && ($p->code === null || $p->code === $code || $p->claimedAt($companyId)))
            ->sortByDesc(fn (self $p) => $p->discountFor($subtotal))
            ->first(fn (self $p) => $p->discountFor($subtotal) > 0);
    }

    /**
     * Cek kode promo yang diketik user: [Promo|null, pesan error|null].
     * $companyId null = calon pelanggan (halaman daftar) → promo khusus perusahaan tidak berlaku.
     */
    public static function checkCode(?string $code, ?int $companyId = null): array
    {
        $code  = self::normalizeCode($code);
        $promo = $code ? static::where('code', $code)->first() : null;

        if (! $promo || ! $promo->is_active || ($promo->company_id && $promo->company_id !== $companyId)) {
            return [null, 'Kode promo tidak ditemukan.'];
        }

        if (! $promo->isAvailableFor($companyId)) {
            return [null, $promo->usageEndsAt($companyId)
                ? 'Masa promo untuk kode ini sudah habis.'
                : ($promo->start_date->isFuture() ? 'Kode promo belum berlaku.' : 'Kode promo sudah berakhir.')];
        }

        return [$promo, null];
    }

    /** Potongan rupiah untuk subtotal (tidak melebihi subtotal). */
    public function discountFor(int $subtotal): int
    {
        $discount = $this->discount_type === 'percent'
            ? (int) round($subtotal * $this->discount_value / 100)
            : (int) $this->discount_value;

        return max(0, min($discount, $subtotal));
    }

    /** "20%" / "Rp 50.000" */
    public function valueLabel(): string
    {
        return $this->discount_type === 'percent'
            ? PpnRate::formatRate($this->discount_value)
            : 'Rp ' . number_format($this->discount_value, 0, ',', '.');
    }

    /** berlaku | akan_datang | berakhir | nonaktif */
    public function status(): string
    {
        $today = now()->startOfDay();

        return match (true) {
            ! $this->is_active                              => 'nonaktif',
            $this->start_date->gt($today)                   => 'akan_datang',
            $this->end_date && $this->end_date->lt($today)  => 'berakhir',
            default                                         => 'berlaku',
        };
    }
}
