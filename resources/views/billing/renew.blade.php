@extends('layouts.app')

@section('title', 'Pilih Paket')
@section('page-title', 'Pilih Paket')

@section('content')
@php
    $currentPlan  = $limits->plan();
    $tierCards    = $packages->where('type', 'tier')->values();
    $maxSaving    = $tierCards->map(fn ($p) => $p->yearlySavingPercent())->max() ?? 0;
    $isExpired    = $registrant?->isExpired() ?? false;
    $isLifetime   = ! $registrant || $registrant->isLifetime();
    $daysLeft     = $isLifetime ? null : (int) ceil(now()->diffInDays($registrant->active_until, false));

    // Bar pemakaian kuota paket aktif: [label, terpakai, batas (null = unlimited), teks terpakai, teks batas].
    $maxStorage = $limits->maxStorageBytes();
    $usage = [
        ['Project', $limits->projectCount(), $limits->maxProjects(), $limits->projectCount(), \App\Models\Package::limitDisplay($limits->maxProjects())],
        ['User', $limits->userCount(), $limits->maxUsers(), $limits->userCount(), \App\Models\Package::limitDisplay($limits->maxUsers())],
        ['Storage', $limits->storageUsedBytes(), $maxStorage, \App\Support\PlanLimits::humanBytes($limits->storageUsedBytes()), $limits->storageLimitLabel()],
    ];
@endphp

<div class="max-w-6xl mx-auto py-6 space-y-5" x-data="{ cycle: 'monthly' }">

    {{-- Judul + siklus tagihan --}}
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">Pilih paket untuk tim Anda</h1>
            <p class="text-sm text-slate-500 mt-1">
                Harga per user, belum termasuk PPN {{ $ppnRate ? \App\Models\PpnRate::formatRate($ppnRate->rate) : '' }}. Upgrade atau perpanjang kapan saja.
            </p>
        </div>
        @include('billing._cycle-toggle', ['maxSaving' => $maxSaving])
    </div>

    {{-- Paket aktif + pemakaian kuota --}}
    <div class="rounded-2xl border bg-white px-6 py-5 flex flex-col lg:flex-row lg:items-center gap-5 {{ $isExpired ? 'border-red-200' : 'border-slate-200' }}">
        <div class="flex items-center gap-4 lg:w-[38%] shrink-0">
            <span class="w-11 h-11 shrink-0 rounded-xl flex items-center justify-center {{ $isExpired ? 'bg-red-50 text-red-600' : 'bg-amber-50 text-amber-600' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
            <div class="min-w-0">
                <p class="text-base font-bold text-slate-900 flex items-center gap-2 flex-wrap">
                    Paket {{ $limits->planName() }}
                    @if($isExpired)
                        <span class="px-2 py-0.5 rounded-full bg-red-50 text-red-700 text-[11px] font-semibold">Berakhir</span>
                    @else
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-semibold">Aktif</span>
                    @endif
                </p>
                <p class="text-sm text-slate-500 mt-0.5">
                    @if(! $registrant)
                        Data pendaftar perusahaan tidak ditemukan. Hubungi administrator sistem.
                    @elseif($isLifetime)
                        Tanpa masa berakhir. Upgrade untuk menambah kuota.
                    @elseif($isExpired)
                        Berakhir sejak <span class="font-semibold text-red-700">{{ $registrant->active_until->translatedFormat('d M Y') }}</span> · pilih paket untuk memperpanjang
                    @else
                        Aktif hingga <span class="font-semibold text-slate-900">{{ $registrant->active_until->translatedFormat('d M Y') }}</span>
                        · {{ $daysLeft === 0 ? 'berakhir hari ini' : 'berakhir dalam ' . $daysLeft . ' hari' }}
                    @endif
                </p>
            </div>
        </div>

        @if($currentPlan)
            <div class="flex-1 grid grid-cols-1 sm:grid-cols-3 gap-5">
                @foreach($usage as [$label, $used, $max, $usedText, $maxText])
                    @php $pct = $max ? min(100, round($used / max(1, $max) * 100)) : 0; @endphp
                    <div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-500">{{ $label }}</span>
                            <span><span class="font-semibold text-slate-900">{{ $usedText }}</span> <span class="text-slate-400">/ {{ $maxText }}</span></span>
                        </div>
                        <div class="mt-2 h-1.5 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full {{ $pct >= 90 ? 'bg-red-500' : ($label === 'Storage' ? 'bg-emerald-500' : 'bg-blue-600') }}"
                                 style="width: {{ $max ? max($pct, $used > 0 ? 3 : 0) : 0 }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Kartu paket --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($tierCards as $package)
            @php
                $owned   = in_array($package->slug, $ownedSlugs);
                $quotes  = ['monthly' => $package->quote($userCount, 'monthly', $registrant?->company_id), 'yearly' => $package->quote($userCount, 'yearly', $registrant?->company_id)];
                $isUp    = $currentPlan && $package->sort_order > $currentPlan->sort_order;
                $ctaText = $owned ? 'Perpanjang ' . $package->name : ($isUp ? 'Upgrade ke ' . $package->name : 'Pilih ' . $package->name);
            @endphp
            <div class="relative rounded-2xl bg-white p-6 flex flex-col {{ $owned ? 'border-2 border-blue-600 shadow-md' : 'border border-slate-200' }}">
                <div class="flex items-start justify-between gap-2">
                    <h3 class="text-lg font-bold text-slate-900">{{ $package->name }}</h3>
                    @if($owned)
                        <span class="shrink-0 px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 text-[11px] font-semibold">Paket Anda</span>
                    @elseif($package->is_popular)
                        <span class="shrink-0 px-2.5 py-0.5 rounded-full bg-blue-600 text-white text-[11px] font-semibold">Paling Populer</span>
                    @endif
                </div>
                <p class="text-sm text-slate-500 mt-1 min-h-[2.5rem]">{{ $package->description }}</p>

                <div class="mt-4">
                    <p class="flex items-baseline gap-1.5 flex-wrap">
                        <span class="text-3xl font-extrabold tracking-tight text-slate-900"
                              x-text="cycle === 'yearly' ? @js($package::rupiah($package->pricePerUser('yearly'))) : @js($package::rupiah($package->price))">{{ $package::rupiah($package->price) }}</span>
                        <span class="text-sm text-slate-500">/ user / bulan</span>
                    </p>
                    @if($package->addon_monthly)
                        <p class="text-xs text-slate-500 mt-0.5">+ {{ $package::rupiah($package->addon_monthly) }} / bulan tambahan storage & project</p>
                    @endif
                    @if($package->yearlySavingPercent())
                        <p class="text-xs font-semibold text-emerald-600 mt-1"
                           x-text="cycle === 'yearly' ? 'Hemat {{ $package->yearlySavingPercent() }}% dibanding bulanan · ditagih tahunan' : 'Atau hemat {{ $package->yearlySavingPercent() }}% dengan paket tahunan'">
                            Atau hemat {{ $package->yearlySavingPercent() }}% dengan paket tahunan
                        </p>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Tahunan {{ $package::rupiah($package->pricePerUser('yearly') * 12) }} / user / tahun
                        </p>
                    @endif
                </div>

                @include('billing._quota', ['package' => $package])
                @include('billing._features', ['package' => $package, 'circle' => true])

                <div class="flex-1"></div>

                @if($ppnRate)
                    @foreach($quotes as $cycleKey => $quote)
                        <div class="mt-5 rounded-xl bg-slate-50 border border-slate-100 p-4" x-show="cycle === '{{ $cycleKey }}'" @if($cycleKey === 'yearly') x-cloak @endif>
                            <p class="text-xs font-medium text-slate-500 mb-2">
                                Estimasi {{ $cycleKey === 'yearly' ? 'tahunan' : 'bulanan' }} untuk {{ $quote['users'] }} user
                            </p>
                            @include('billing._price-breakdown', $quote + [
                                'priceLabel' => $package::rupiah($quote['price_per_user']) . ' × ' . $quote['users'] . ' user' . ($cycleKey === 'yearly' ? ' × 12 bln' : ''),
                                'promoLabel' => $quote['promo']?->name,
                            ])
                            <p class="text-[11px] text-slate-400 mt-1.5">+ biaya layanan sesuai metode bayar</p>
                        </div>
                    @endforeach
                @endif

                @if($registrant)
                    <a :href="@js(route('billing.checkout.show', [$package, 'users' => $quotes['monthly']['users']])) + '&cycle=' + cycle"
                       href="{{ route('billing.checkout.show', [$package, 'users' => $quotes['monthly']['users']]) }}"
                       class="mt-5 block w-full text-center py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold transition-colors">
                        {{ $ctaText }}
                    </a>
                @endif
            </div>
        @empty
            <p class="text-sm text-slate-500 md:col-span-3">Belum ada paket tersedia.</p>
        @endforelse
    </div>

    @include('billing._range-style')
    {{-- ── Paket Custom: atur user, storage & project sendiri → checkout DOKU ── --}}
    @if($customData && $registrant)
    @php
        $initStorage = $currentCustom ? (int) round(\App\Models\Package::storageLabelToGb($currentCustom->storage_label) ?? 0) : 0;
        $customInit  = [
            'users'      => max($customData['min'], min($customData['max'], $userCount)),
            'storageIdx' => max(0, array_search($initStorage, $customData['storage_steps'], true) ?: 0),
            'projects'   => $currentCustom && $currentCustom->max_projects ? $currentCustom->max_projects : $customData['included_projects'],
            'unlimited'  => $currentCustom ? $currentCustom->max_projects === null : false,
        ];
    @endphp
    <form method="POST" action="{{ route('billing.custom') }}"
          x-data="renewCustom(@js($customData), @js($customInit), {{ (float) ($ppnRate?->rate ?? 0) }})"
          class="rounded-2xl bg-white p-6 sm:p-7 {{ $currentCustom ? 'border-2 border-blue-600 shadow-md' : 'border border-slate-200' }}">
        @csrf
        <input type="hidden" name="users" :value="users">
        <input type="hidden" name="storage_gb" :value="storageGb">
        <input type="hidden" name="projects" :value="unlimited ? '' : projects">
        <input type="hidden" name="unlimited_projects" :value="unlimited ? 1 : 0">

        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
            <div>
                <h3 class="text-lg font-bold text-slate-900">Custom</h3>
                <p class="text-sm text-slate-500 mt-0.5">
                    Atur sendiri jumlah user, storage & project. Mulai {{ \App\Models\Package::rupiah($customData['price']) }} / user / bulan,
                    sudah termasuk {{ $customData['included_gb'] }} GB & {{ $customData['included_projects'] }} project.
                </p>
            </div>
            @if($currentCustom)
                <span class="shrink-0 px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 text-[11px] font-semibold">Paket Anda: {{ $currentCustom->storage_label }} · {{ $currentCustom->projectsQuotaLabel() }}</span>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-5">
            <div class="rounded-xl border border-slate-200 p-4">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-semibold text-slate-600 uppercase tracking-wide">User</span>
                    <span class="font-bold text-blue-700 bg-blue-50 rounded-full px-2.5 py-0.5" x-text="Number(users).toLocaleString('id-ID') + ' user'"></span>
                </div>
                <input type="range" x-model.number="users" :min="c.min" :max="c.max" step="1" class="range-slider mt-4 mb-2" :style="`--p:${((c.max) - (c.min)) > 0 ? ((users) - (c.min)) / ((c.max) - (c.min)) * 100 : 0}%`">
                <div class="flex justify-between text-[11px] text-slate-400"><span x-text="c.min"></span><span x-text="c.max"></span></div>
            </div>
            <div class="rounded-xl border border-slate-200 p-4">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-semibold text-slate-600 uppercase tracking-wide">Storage</span>
                    <span class="font-bold text-blue-700 bg-blue-50 rounded-full px-2.5 py-0.5" x-text="fmtGb(storageGb)"></span>
                </div>
                <input type="range" x-model.number="storageIdx" min="0" :max="c.storage_steps.length - 1" step="1" class="range-slider mt-4 mb-2" :style="`--p:${((c.storage_steps.length - 1) - (0)) > 0 ? ((storageIdx) - (0)) / ((c.storage_steps.length - 1) - (0)) * 100 : 0}%`">
                <div class="flex justify-between text-[11px] text-slate-400">
                    <span x-text="fmtGb(c.storage_steps[0]) + ' (termasuk)'"></span>
                    <span x-text="fmtGb(c.storage_steps[c.storage_steps.length - 1])"></span>
                </div>
            </div>
            <div class="rounded-xl border border-slate-200 p-4">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-semibold text-slate-600 uppercase tracking-wide">Project</span>
                    <span class="font-bold text-blue-700 bg-blue-50 rounded-full px-2.5 py-0.5" x-text="unlimited ? 'Unlimited' : projects + ' project'"></span>
                </div>
                <input type="range" x-model.number="projects" :min="c.included_projects" :max="c.max_projects" step="1" :disabled="unlimited"
                       class="range-slider mt-4 mb-2" :class="unlimited ? 'opacity-40' : ''" :style="`--p:${((c.max_projects) - (c.included_projects)) > 0 ? ((unlimited ? c.max_projects : projects) - (c.included_projects)) / ((c.max_projects) - (c.included_projects)) * 100 : 0}%`">
                <div class="flex justify-between items-center text-[11px] text-slate-400">
                    <span x-text="c.included_projects + ' (termasuk)'"></span>
                    <label class="inline-flex items-center gap-1.5 text-slate-600 cursor-pointer">
                        <input type="checkbox" x-model="unlimited" class="accent-blue-600"> Unlimited
                    </label>
                </div>
            </div>
        </div>

        <div class="mt-5 grid grid-cols-1 lg:grid-cols-5 gap-5 items-end">
            <div class="lg:col-span-3 rounded-xl bg-slate-50 border border-slate-100 p-4 text-sm space-y-1.5">
                <p class="text-xs font-medium text-slate-500 mb-1">Estimasi bulanan</p>
                <div class="flex justify-between gap-3 text-slate-500">
                    <span x-text="rp(c.price) + ' × ' + users + ' user'"></span>
                    <span class="text-slate-800 whitespace-nowrap" x-text="rp(c.price * users)"></span>
                </div>
                <div class="flex justify-between gap-3 text-slate-500">
                    <span>Tambahan storage & project</span>
                    <span class="text-slate-800 whitespace-nowrap" x-text="rp(addon)"></span>
                </div>
                <div class="flex justify-between text-slate-500" x-show="ppnRate > 0">
                    <span x-text="'PPN ' + ppnRate + '%'"></span>
                    <span class="text-slate-800" x-text="rp(ppn)"></span>
                </div>
                <div class="flex justify-between font-bold text-slate-900 border-t border-slate-200 pt-2 mt-1 text-base">
                    <span>Total / bulan</span>
                    <span x-text="rp(subtotal + ppn)"></span>
                </div>
                <p class="text-[11px] text-slate-400">Tahunan, promo & biaya layanan dipilih di halaman pembayaran.</p>
            </div>
            <div class="lg:col-span-2 space-y-3">
                @if($customTemplate && $customTemplate->extraFeatures()->isNotEmpty())
                    <p class="text-sm text-slate-500">Termasuk {{ $customTemplate->extraFeaturesSentence() }}.</p>
                @endif
                <button type="submit" class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold transition-colors">
                    {{ $currentCustom ? 'Perpanjang / Ubah Paket Custom' : 'Berlangganan Custom' }}
                </button>
            </div>
        </div>
    </form>

    <script>
    function renewCustom(c, init, ppnRate) {
        return {
            c, ppnRate, ...init,
            get storageGb() { return this.c.storage_steps[this.storageIdx] ?? this.c.storage_steps[0]; },
            // Rumus sama dengan Package::customAddon() di server.
            get addon() {
                const storage  = Math.max(0, this.storageGb - this.c.included_gb) * this.c.per_gb;
                const projects = this.unlimited ? this.c.unlimited_projects : Math.max(0, this.projects - this.c.included_projects) * this.c.per_project;
                return storage + projects;
            },
            get subtotal() { return this.c.price * this.users + this.addon; },
            get ppn() { return Math.round(this.subtotal * this.ppnRate / 100); },
            fmtGb(gb) { return gb >= 1024 && gb % 1024 === 0 ? (gb / 1024) + ' TB' : gb + ' GB'; },
            rp(v) { return 'Rp ' + Number(v ?? 0).toLocaleString('id-ID'); },
        };
    }
    </script>
    @endif

    {{-- Paket contact-sales (mis. Enterprise) — bukan lewat DOKU --}}
    @if($contactPackage)
        @include('billing._enterprise-banner', ['package' => $contactPackage, 'subject' => 'Perpanjangan Akun Flovig - ' . $contactPackage->name])
    @endif

    <p class="text-center text-xs text-slate-400 pt-2">Semua harga dalam Rupiah. Biaya layanan mengikuti metode pembayaran yang dipilih.</p>
</div>
@endsection
