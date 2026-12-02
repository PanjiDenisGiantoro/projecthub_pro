{{--
    Tombol Arsipkan / Aktifkan Lagi project (project tidak bisa dihapus, hanya diarsipkan;
    tetap dihitung ke limit paket). Konfirmasi SweetAlert lewat data-confirm-submit (layouts.app).
    Pakai: @include('projects.partials.archive-button', ['project' => $project, 'size' => 'grid'|'list'])
--}}
@can('delete project')
    @php
        $archived = $project->isArchived();
        $btnCls = ($size ?? 'list') === 'grid'
            ? 'w-full py-2.5 px-3 rounded-xl'
            : 'px-3 py-1.5 rounded-lg';
    @endphp
    <form method="POST" class="{{ ($size ?? 'list') === 'grid' ? 'flex-1' : '' }}"
          action="{{ route($archived ? 'projects.unarchive' : 'projects.archive', $project) }}"
          data-confirm-submit="{{ $archived ? 'Aktifkan lagi project ini?' : 'Arsipkan project ini?' }}"
          data-confirm-text="{{ $archived
              ? $project->name . ' akan tampil kembali di daftar project.'
              : $project->name . ' akan disembunyikan dari daftar project (bisa diaktifkan lagi kapan saja) dan tetap dihitung ke limit project paket. Project tidak bisa dihapus.' }}"
          data-confirm-btn="{{ $archived ? 'Ya, Aktifkan' : 'Ya, Arsipkan' }}">
        @csrf
        <button type="submit" title="{{ $archived ? 'Aktifkan lagi' : 'Arsipkan' }}"
                class="{{ $btnCls }} inline-flex items-center justify-center gap-1.5 bg-white hover:bg-gray-50 border border-gray-200/90 text-gray-700 text-xs font-semibold transition cursor-pointer">
            @if($archived)
                <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                Aktifkan
            @else
                <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                Arsipkan
            @endif
        </button>
    </form>
@endcan
