{{--
    Daftar fitur paket dari tabel package_features (Superadmin → Paket → Fitur), selain baris kuota
    user/project/storage yang sudah tampil sebagai chip lewat billing._quota.
    Pakai: @include('billing._features', ['package' => $package, 'circle' => false])  (circle = centang dalam lingkaran, dipakai di billing)
--}}
@if($package->extraFeatures()->isNotEmpty())
    <ul class="mt-5 pt-5 border-t border-slate-100 space-y-2">
        @foreach($package->extraFeatures() as $feature)
            <li class="flex items-start gap-2 text-[13px] leading-5 text-slate-700">
                @if($circle ?? false)
                    <span class="mt-[1px] w-[18px] h-[18px] shrink-0 rounded-full bg-emerald-50 flex items-center justify-center">
                        <svg class="w-2.5 h-2.5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </span>
                @else
                    <svg class="mt-[3px] w-3.5 h-3.5 shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                @endif
                <span>{{ $feature->label }}</span>
            </li>
        @endforeach
    </ul>
@endif
