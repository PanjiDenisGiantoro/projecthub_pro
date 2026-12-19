{{--
    Toggle siklus tagihan Bulanan / Tahunan. Butuh variabel Alpine `cycle` ('monthly' | 'yearly') di scope induk.
    Pakai: @include('billing._cycle-toggle', ['maxSaving' => 30])
--}}
<div class="inline-flex self-start sm:self-auto rounded-full bg-white border border-slate-200 p-1 text-sm font-semibold shadow-sm">
    <button type="button" @click="cycle = 'monthly'" class="px-5 py-2 rounded-full transition-colors"
            :class="cycle === 'monthly' ? 'bg-blue-600 text-white' : 'text-slate-700 hover:text-slate-900'">Bulanan</button>
    <button type="button" @click="cycle = 'yearly'" class="px-5 py-2 rounded-full transition-colors"
            :class="cycle === 'yearly' ? 'bg-blue-600 text-white' : 'text-slate-700 hover:text-slate-900'">
        Tahunan
        @if(($maxSaving ?? 0) > 0)
            <span :class="cycle === 'yearly' ? 'text-blue-100' : 'text-emerald-600'">hemat s/d {{ $maxSaving }}%</span>
        @endif
    </button>
</div>
