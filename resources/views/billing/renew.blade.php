@extends('layouts.app')

@section('title', 'Perpanjang Langganan')
@section('page-title', 'Perpanjang Langganan')

@section('content')
<div class="max-w-4xl mx-auto py-6 space-y-5">

    {{-- Status masa aktif --}}
    <div class="rounded-2xl border p-5 {{ $registrant?->isExpired() ? 'bg-red-50 border-red-200' : 'bg-amber-50 border-amber-200' }}">
        <h2 class="text-lg font-bold {{ $registrant?->isExpired() ? 'text-red-800' : 'text-amber-800' }}">
            @if(!$registrant || $registrant->isLifetime())
                Status Langganan
            @elseif($registrant->isExpired())
                Masa Aktif Telah Berakhir
            @else
                Masa Aktif Perusahaan Anda
            @endif
        </h2>
        <p class="text-sm mt-1 {{ $registrant?->isExpired() ? 'text-red-700' : 'text-amber-700' }}">
            @if(!$registrant || $registrant->isLifetime())
                Perusahaan Anda memakai paket {{ $limits->planName() }} tanpa masa berakhir. Upgrade untuk menambah kuota.
            @elseif($registrant->isExpired())
                Berakhir sejak {{ $registrant->active_until->translatedFormat('d M Y') }}. Pilih paket di bawah untuk memperpanjang.
            @else
                Aktif hingga {{ $registrant->active_until->translatedFormat('d M Y') }}.
            @endif
        </p>
        @if($limits->plan())
            <div class="mt-3 flex flex-wrap gap-2 text-xs font-medium">
                <span class="px-2.5 py-1 rounded-full bg-white/70 border border-gray-200 text-gray-700">Paket: {{ $limits->planName() }}</span>
                <span class="px-2.5 py-1 rounded-full bg-white/70 border {{ $limits->canAddProject() ? 'border-gray-200 text-gray-700' : 'border-red-300 text-red-700' }}">
                    Project: {{ $limits->projectCount() }} / {{ \App\Models\Package::limitDisplay($limits->maxProjects()) }}
                </span>
                <span class="px-2.5 py-1 rounded-full bg-white/70 border {{ $limits->canAddUser() ? 'border-gray-200 text-gray-700' : 'border-red-300 text-red-700' }}">
                    User: {{ $limits->userCount() }} / {{ \App\Models\Package::limitDisplay($limits->maxUsers()) }}
                </span>
                @php $maxStorage = $limits->maxStorageBytes(); @endphp
                <span class="px-2.5 py-1 rounded-full bg-white/70 border {{ $maxStorage === null || $limits->storageUsedBytes() < $maxStorage * 0.9 ? 'border-gray-200 text-gray-700' : 'border-red-300 text-red-700' }}">
                    Storage: {{ \App\Support\PlanLimits::humanBytes($limits->storageUsedBytes()) }} / {{ $limits->storageLimitLabel() }}
                </span>
            </div>
        @endif
    </div>

    @if(!$registrant)
        <div class="rounded-2xl border border-gray-200 bg-white p-5">
            <p class="text-sm text-gray-600">
                Data pendaftar perusahaan tidak ditemukan. Silakan hubungi administrator sistem.
            </p>
        </div>
    @endif

    {{-- Daftar Paket --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($packages as $package)
            @php $owned = in_array($package->slug, $ownedSlugs); @endphp
            <div class="rounded-2xl border border-blue-200 bg-white p-6 flex flex-col shadow-sm relative">
                @if($package->is_popular)
                    <span class="absolute -top-3 left-6 px-2.5 py-0.5 rounded-full bg-blue-600 text-white text-[11px] font-semibold">Paling Populer</span>
                @endif
                <div class="flex items-start justify-between gap-2 {{ $package->is_popular ? 'mt-1' : '' }}">
                    <h3 class="text-base font-bold text-gray-900">{{ $package->name }}</h3>
                    @if($owned)
                        <span class="shrink-0 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-semibold">Aktif</span>
                    @endif
                </div>
                <p class="text-sm text-gray-500 mt-2 flex-1">{{ $package->description }}</p>

                @php $quote = $package->quote($userCount, 'monthly', $registrant?->company_id); @endphp
                <div class="mt-4">
                    <p class="text-2xl font-bold text-gray-900">{{ $package::rupiah($package->price) }}</p>
                    <p class="text-xs text-gray-400 mt-0.5">/ user / bulan</p>
                    @if($package->addon_monthly)
                        <p class="text-xs text-gray-500 mt-0.5">+ {{ $package::rupiah($package->addon_monthly) }} / bulan tambahan storage & project</p>
                    @endif
                    @if($package->yearlySavingPercent())
                        <p class="text-xs text-emerald-600 mt-1">Tahunan {{ $package::rupiah($package->pricePerUser('yearly') * 12) }} / user / tahun (hemat {{ $package->yearlySavingPercent() }}%)</p>
                    @endif
                </div>

                @include('billing._quota', ['package' => $package])

                @if($ppnRate)
                    <div class="mt-3 rounded-xl bg-gray-50 p-3">
                        <p class="text-[11px] text-gray-500 mb-1">Estimasi bulanan untuk {{ $quote['users'] }} user</p>
                        @include('billing._price-breakdown', $quote + [
                            'priceLabel' => $package::rupiah($quote['price_per_user']) . ' × ' . $quote['users'] . ' user',
                            'promoLabel' => $quote['promo']?->name,
                        ])
                        <p class="text-[11px] text-gray-400 mt-1">+ biaya layanan sesuai metode bayar</p>
                    </div>
                @endif

                @if($registrant)
                    <a href="{{ route('billing.checkout.show', [$package, 'users' => $quote['users']]) }}"
                       class="mt-5 block w-full text-center py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition-colors">
                        {{ $owned ? 'Perpanjang' : 'Berlangganan' }}
                    </a>
                @endif
            </div>
        @empty
            <p class="text-sm text-gray-500 col-span-2">Belum ada paket tersedia.</p>
        @endforelse

        {{-- Paket contact-sales (mis. Enterprise) — bukan lewat DOKU --}}
        @if($contactPackage)
            <div class="rounded-2xl border border-gray-200 bg-white p-6 flex flex-col shadow-sm">
                <h3 class="text-base font-bold text-gray-900">{{ $contactPackage->name }}</h3>
                <p class="text-sm text-gray-500 mt-2 flex-1">{{ $contactPackage->description }}</p>

                <div class="mt-4">
                    <p class="text-2xl font-bold text-gray-900">{{ $contactPackage->priceDisplay() }}</p>
                    <p class="text-xs text-gray-400 mt-0.5">{{ $contactPackage->price_period }}</p>
                </div>

                @include('billing._quota', ['package' => $contactPackage])

                <a href="mailto:sales@projecthubpro.id?subject={{ urlencode('Perpanjangan Akun Flovig - ' . $contactPackage->name) }}"
                   class="mt-5 w-full inline-flex items-center justify-center py-2.5 rounded-xl border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-semibold transition-colors">
                    {{ $contactPackage->cta_label }}
                </a>
            </div>
        @endif
    </div>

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
          class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
        @csrf
        <input type="hidden" name="users" :value="users">
        <input type="hidden" name="storage_gb" :value="storageGb">
        <input type="hidden" name="projects" :value="unlimited ? '' : projects">
        <input type="hidden" name="unlimited_projects" :value="unlimited ? 1 : 0">

        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
            <div>
                <h3 class="text-base font-bold text-gray-900">Custom</h3>
                <p class="text-sm text-gray-500 mt-0.5">
                    Atur sendiri jumlah user, storage & project. {{ \App\Models\Package::rupiah($customData['price']) }} / user / bulan,
                    termasuk {{ $customData['included_gb'] }} GB & {{ $customData['included_projects'] }} project.
                </p>
            </div>
            @if($currentCustom)
                <span class="shrink-0 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-semibold">Paket Anda: {{ $currentCustom->storage_label }} · {{ $currentCustom->projectsQuotaLabel() }}</span>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mt-5">
            <div>
                <div class="flex items-center justify-between text-xs">
                    <span class="font-semibold text-gray-600 uppercase tracking-wide">User</span>
                    <span class="font-bold text-gray-900" x-text="Number(users).toLocaleString('id-ID') + ' user'"></span>
                </div>
                <input type="range" x-model.number="users" :min="c.min" :max="c.max" step="1" class="w-full mt-2 accent-blue-600">
                <div class="flex justify-between text-[11px] text-gray-400"><span x-text="c.min"></span><span x-text="c.max"></span></div>
            </div>
            <div>
                <div class="flex items-center justify-between text-xs">
                    <span class="font-semibold text-gray-600 uppercase tracking-wide">Storage</span>
                    <span class="font-bold text-gray-900" x-text="fmtGb(storageGb)"></span>
                </div>
                <input type="range" x-model.number="storageIdx" min="0" :max="c.storage_steps.length - 1" step="1" class="w-full mt-2 accent-blue-600">
                <div class="flex justify-between text-[11px] text-gray-400">
                    <span x-text="fmtGb(c.storage_steps[0]) + ' (termasuk)'"></span>
                    <span x-text="fmtGb(c.storage_steps[c.storage_steps.length - 1])"></span>
                </div>
            </div>
            <div>
                <div class="flex items-center justify-between text-xs">
                    <span class="font-semibold text-gray-600 uppercase tracking-wide">Project</span>
                    <span class="font-bold text-gray-900" x-text="unlimited ? 'Unlimited' : projects + ' project'"></span>
                </div>
                <input type="range" x-model.number="projects" :min="c.included_projects" :max="c.max_projects" step="1" :disabled="unlimited"
                       class="w-full mt-2 accent-blue-600" :class="unlimited ? 'opacity-40' : ''">
                <div class="flex justify-between items-center text-[11px] text-gray-400">
                    <span x-text="c.included_projects + ' (termasuk)'"></span>
                    <label class="inline-flex items-center gap-1.5 text-gray-600 cursor-pointer">
                        <input type="checkbox" x-model="unlimited" class="accent-blue-600"> Unlimited
                    </label>
                </div>
            </div>
        </div>

        <div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-5 items-end">
            <div class="rounded-xl bg-gray-50 p-3 text-sm space-y-1">
                <p class="text-[11px] text-gray-500 mb-1">Estimasi bulanan</p>
                <div class="flex justify-between gap-3 text-gray-500">
                    <span x-text="rp(c.price) + ' × ' + users + ' user'"></span>
                    <span class="text-gray-800 whitespace-nowrap" x-text="rp(c.price * users)"></span>
                </div>
                <div class="flex justify-between gap-3 text-gray-500">
                    <span x-text="'Tambahan: ' + fmtGb(storageGb) + ' storage · ' + (unlimited ? 'project unlimited' : projects + ' project')"></span>
                    <span class="text-gray-800 whitespace-nowrap" x-text="rp(addon)"></span>
                </div>
                <div class="flex justify-between text-gray-500" x-show="ppnRate > 0">
                    <span x-text="'PPN ' + ppnRate + '%'"></span>
                    <span class="text-gray-800" x-text="rp(ppn)"></span>
                </div>
                <div class="flex justify-between font-semibold text-gray-900 border-t border-gray-200 pt-1">
                    <span>Total / bulan</span>
                    <span x-text="rp(subtotal + ppn)"></span>
                </div>
                <p class="text-[11px] text-gray-400">Tahunan, promo & biaya layanan dipilih di halaman pembayaran.</p>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition-colors">
                {{ $currentCustom ? 'Perpanjang / Ubah Paket Custom' : 'Berlangganan Custom' }}
            </button>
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
</div>
@endsection
