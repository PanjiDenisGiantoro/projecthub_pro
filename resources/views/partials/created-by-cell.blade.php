{{-- Sel tabel "Dibuat Oleh": avatar inisial + nama + tanggal dibuat. --}}
<td class="px-4 py-3">
    @if($user)
        <span class="flex items-center gap-1.5" title="Dibuat {{ $at?->format('d M Y H:i') }}">
            <span class="w-5 h-5 rounded-full bg-gray-100 text-gray-600 text-[10px] font-bold flex items-center justify-center shrink-0">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
            <span class="min-w-0">
                <span class="block text-gray-600 text-xs truncate">{{ $user->name }}</span>
                @if($at)<span class="block text-[10px] text-gray-400">{{ $at->format('d M Y') }}</span>@endif
            </span>
        </span>
    @else
        <span class="text-gray-300 text-xs">—</span>
    @endif
</td>
