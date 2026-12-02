@extends('superadmin.layout')
@section('title', 'Paket Custom')
@section('page-title', 'Paket Custom')

@section('content')
@php
    $r   = $template->customRates();
    $in  = 'w-full bg-slate-800 border border-white/10 rounded-xl px-3 py-2.5 text-sm text-white placeholder-slate-600 focus:outline-none focus:border-blue-500/60';
    $lbl = 'block text-xs font-medium text-slate-400 mb-1.5';
    $rp  = fn ($v) => 'Rp ' . number_format((int) $v, 0, ',', '.');
@endphp

<p class="text-sm text-slate-400 mb-5">
    Di halaman daftar, calon pelanggan mengatur sendiri jumlah user, storage dan project, lalu langsung bayar.
    Harga/bulan = harga per user × user + tambahan storage di atas yang termasuk + tambahan project (atau tarif unlimited).
    Tahunan: harga per user tahunan, tambahan ikut diskon yang sama. Tarif baru berlaku untuk pendaftaran berikutnya.
</p>

@if($errors->any())
    <div class="mb-4 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
        @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
    </div>
@endif

<form method="POST" action="{{ route('superadmin.custom-package.update') }}" class="bg-slate-800/60 border border-white/5 rounded-2xl p-6 space-y-5">
    @csrf @method('PUT')

    <label class="inline-flex items-center gap-2 text-sm text-slate-300 cursor-pointer">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $template->is_active)) class="accent-blue-500">
        Tampilkan card Custom di halaman daftar
    </label>

    <div>
        <p class="text-sm font-semibold text-white mb-3">Harga per user & rentang user</p>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div><label class="{{ $lbl }}">Harga / user / bulan</label><input type="number" name="price" min="1" value="{{ old('price', $template->price) }}" class="{{ $in }}"></div>
            <div><label class="{{ $lbl }}">Harga / user / bulan (tahunan)</label><input type="number" name="price_yearly" min="1" value="{{ old('price_yearly', $template->price_yearly) }}" class="{{ $in }}"></div>
            <div><label class="{{ $lbl }}">Minimal user</label><input type="number" name="min_users" min="1" value="{{ old('min_users', $template->min_users) }}" class="{{ $in }}"></div>
            <div><label class="{{ $lbl }}">Maksimal user</label><input type="number" name="max_users" min="2" value="{{ old('max_users', $template->max_users) }}" class="{{ $in }}"></div>
        </div>
    </div>

    <div>
        <p class="text-sm font-semibold text-white mb-3">Storage</p>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div><label class="{{ $lbl }}">Termasuk (GB)</label><input type="number" name="included_gb" min="1" value="{{ old('included_gb', $template->includedStorageGb()) }}" class="{{ $in }}"></div>
            <div><label class="{{ $lbl }}">Maksimal (GB)</label><input type="number" name="max_storage_gb" min="2" value="{{ old('max_storage_gb', $r['max_storage_gb']) }}" class="{{ $in }}"></div>
            <div><label class="{{ $lbl }}">Tarif / GB tambahan / bulan</label><input type="number" name="per_gb" min="0" value="{{ old('per_gb', $r['per_gb']) }}" class="{{ $in }}"></div>
        </div>
    </div>

    <div>
        <p class="text-sm font-semibold text-white mb-3">Project</p>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div><label class="{{ $lbl }}">Termasuk</label><input type="number" name="included_projects" min="1" value="{{ old('included_projects', $template->max_projects) }}" class="{{ $in }}"></div>
            <div><label class="{{ $lbl }}">Maksimal (slider)</label><input type="number" name="max_projects" min="1" value="{{ old('max_projects', $r['max_projects']) }}" class="{{ $in }}"></div>
            <div><label class="{{ $lbl }}">Tarif / project tambahan / bulan</label><input type="number" name="per_project" min="0" value="{{ old('per_project', $r['per_project']) }}" class="{{ $in }}"></div>
            <div><label class="{{ $lbl }}">Tarif project unlimited / bulan</label><input type="number" name="unlimited_projects" min="0" value="{{ old('unlimited_projects', $r['unlimited_projects']) }}" class="{{ $in }}"></div>
        </div>
    </div>

    <div class="flex justify-end">
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-sm font-semibold">Simpan Tarif</button>
    </div>
</form>

<h2 class="text-sm font-semibold text-white mt-8 mb-3">Perusahaan dengan paket custom</h2>
<div class="bg-slate-800/60 border border-white/5 rounded-2xl overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-white/5 text-xs text-slate-500 uppercase tracking-wide">
                <th class="text-left px-6 py-3 font-medium">Perusahaan</th>
                <th class="text-left px-6 py-3 font-medium">User</th>
                <th class="text-left px-6 py-3 font-medium">Storage</th>
                <th class="text-left px-6 py-3 font-medium">Project</th>
                <th class="text-left px-6 py-3 font-medium">Tambahan / bulan</th>
                <th class="text-left px-6 py-3 font-medium">Pembayaran terakhir</th>
                <th class="text-left px-6 py-3 font-medium">Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-white/5">
            @forelse($companyPackages as $p)
                @php $o = $lastOrders[$p->id] ?? null; @endphp
                <tr>
                    <td class="px-6 py-4 font-semibold text-white">{{ $p->company?->name ?? '#' . $p->company_id }}</td>
                    <td class="px-6 py-4 text-slate-300">{{ $o?->user_count ?? '—' }}</td>
                    <td class="px-6 py-4 text-slate-300">{{ $p->storage_label }}</td>
                    <td class="px-6 py-4 text-slate-300">{{ $p->projectsQuotaLabel() }}</td>
                    <td class="px-6 py-4 text-slate-300">{{ $rp($p->addon_monthly) }}</td>
                    <td class="px-6 py-4 text-slate-400 text-xs">{{ $o ? $o->paid_at?->translatedFormat('d M Y') . ' · ' . $rp($o->amount) : 'Belum bayar' }}</td>
                    <td class="px-6 py-4">
                        @if($p->users_count)
                            <span class="text-xs px-2 py-0.5 rounded-full bg-green-500/15 text-green-400">Dipakai</span>
                        @else
                            <span class="text-xs px-2 py-0.5 rounded-full bg-slate-500/15 text-slate-300">Belum aktif</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-6 py-10 text-center text-slate-500">Belum ada perusahaan dengan paket custom.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
