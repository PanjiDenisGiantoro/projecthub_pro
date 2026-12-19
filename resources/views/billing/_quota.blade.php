{{--
    Kuota paket: rentang user (masih termasuk paket), batas project & storage, sebagai 3 chip.
    Diambil dari kolom paket (Superadmin → Paket: Min/Max User, Max Project, Storage),
    jadi paket custom (mis. Enterprise) ikut tampil sesuai pengaturannya.
    Pakai: @include('billing._quota', ['package' => $package])
--}}
<div class="grid grid-cols-3 gap-2 mt-5">
    @foreach($package->quotaItems() as $q)
        <div class="rounded-xl bg-slate-50 px-1.5 py-2.5 text-center" title="{{ $q['label'] }}: {{ $q['value'] }}">
            <p class="text-[10px] font-medium uppercase tracking-wide text-slate-500">{{ $q['label'] }}</p>
            <p class="text-sm font-bold text-slate-900 leading-tight mt-0.5 whitespace-nowrap">{{ $q['short'] }}</p>
        </div>
    @endforeach
</div>
