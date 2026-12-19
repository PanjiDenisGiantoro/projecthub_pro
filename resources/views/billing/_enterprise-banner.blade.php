{{--
    Banner paket contact-sales (mis. Enterprise). Ringkasannya = semua baris fitur paket di
    package_features, digabung " · " (mis. "User 200+ · Project unlimited · Storage custom · Dedicated support + SLA").
    Pakai: @include('billing._enterprise-banner', ['package' => $package, 'subject' => 'Paket Enterprise Flovig'])
--}}
<div class="mt-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-2xl bg-slate-900 px-6 py-5">
    <div class="min-w-0">
        <p class="text-base font-bold text-white">
            {{ $package->name }}
            @if($package->tagline)
                <span class="font-normal text-slate-400">· {{ \App\Models\Package::lowerLabel(rtrim($package->tagline, '.')) }}</span>
            @endif
        </p>
        @if($package->features->isNotEmpty())
            <p class="text-sm text-slate-300 mt-0.5">{{ $package->features->pluck('label')->implode(' · ') }}</p>
        @endif
    </div>
    <a href="mailto:sales@projecthubpro.id?subject={{ urlencode($subject ?? ('Paket ' . $package->name . ' Flovig')) }}"
       class="shrink-0 text-center px-5 py-2.5 rounded-xl bg-white hover:bg-slate-100 text-slate-900 text-sm font-semibold transition-colors">
        {{ $package->cta_label ?: 'Hubungi Sales' }}
    </a>
</div>
