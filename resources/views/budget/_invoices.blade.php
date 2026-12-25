{{-- Bagian Invoices di tab Finance: semua invoice project ini. --}}
@php
    $today = now()->startOfDay();
    $statusOf = fn ($invoice) => match (true) {
        $invoice->status === 'overdue', $invoice->status === 'sent' && $invoice->due_date->lt($today) => 'overdue',
        $invoice->status === 'sent' => 'unpaid',
        default => $invoice->status,
    };
    $statusStyles = [
        'draft' => ['Draft', 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300'],
        'unpaid' => ['Not paid yet', 'bg-amber-50 text-amber-600 dark:bg-amber-950/50 dark:text-amber-400'],
        'overdue' => ['Overdue', 'bg-red-50 text-red-600 dark:bg-red-950/50 dark:text-red-400'],
        'paid' => ['Paid', 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400'],
        'cancelled' => ['Cancelled', 'bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400'],
    ];
    $counts = $invoices->countBy($statusOf);
    $statusFilter = isset($statusStyles[request('status')]) ? request('status') : '';
    $shown = $statusFilter ? $invoices->filter(fn ($invoice) => $statusOf($invoice) === $statusFilter) : $invoices;
@endphp
<div class="bg-white dark:bg-gray-850 rounded-2xl overflow-hidden">
    <div class="px-6 py-4.5 flex items-center justify-between flex-wrap gap-3">
        <div>
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Invoices</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">An invoice counts as income once it is marked paid.</p>
        </div>
        @if($canBill)
            <a href="{{ route('invoices.create', ['project_id' => $project->id]) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl transition">+ Create Invoice</a>
        @endif
    </div>

    @if($invoices->isNotEmpty())
    <nav class="px-6 pb-4 flex flex-wrap gap-2" aria-label="Filter invoices">
        @foreach(['' => ['All', null]] + $statusStyles as $value => [$name])
            @if($value === '' || $counts->get($value) || $statusFilter === $value)
            <a href="{{ route('projects.tab', [$project, 'finance', 'section' => 'invoices', 'status' => $value ?: null]) }}" @if($statusFilter === $value) aria-current="true" @endif
               class="px-3 py-1.5 rounded-full text-xs font-semibold transition {{ $statusFilter === $value ? 'bg-blue-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300' }}">{{ $name }} {{ $value === '' ? $invoices->count() : $counts->get($value, 0) }}</a>
            @endif
        @endforeach
    </nav>
    @endif

    @if($shown->isEmpty())
        <div class="text-center py-16">
            <p class="font-semibold text-sm text-gray-600 dark:text-gray-300">{{ $invoices->isEmpty() ? 'No invoices for this project yet' : 'No invoices with this status' }}</p>
            @if($invoices->isEmpty() && $canBill)<p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Create one here, or add an income transaction and choose Bill the client.</p>@endif
        </div>
    @else
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="text-gray-500 dark:text-gray-400 font-semibold border-b border-gray-100 dark:border-gray-800">
                <tr>
                    <th class="px-6 py-3.5">Invoice</th>
                    <th class="px-6 py-3.5">Client</th>
                    <th class="px-6 py-3.5">Issued</th>
                    <th class="px-6 py-3.5">Due</th>
                    <th class="px-6 py-3.5">Status</th>
                    <th class="px-6 py-3.5 text-right">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-gray-800 text-gray-700 dark:text-gray-300">
                @foreach($shown as $invoice)
                @php
                    [$statusName, $statusClass] = $statusStyles[$statusOf($invoice)];
                @endphp
                <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/40 transition-colors">
                    <td class="px-6 py-3.5">
                        <a href="{{ route('invoices.show', $invoice) }}" class="font-semibold text-blue-600 dark:text-blue-400 hover:underline whitespace-nowrap">{{ $invoice->invoice_number }}</a>
                        @if($invoice->notes)<p class="max-w-xs truncate text-gray-500 dark:text-gray-400 mt-0.5">{{ $invoice->notes }}</p>@endif
                    </td>
                    <td class="px-6 py-3.5">{{ $invoice->client?->name ?? '—' }}</td>
                    <td class="px-6 py-3.5 whitespace-nowrap">{{ $invoice->issue_date->format('d M Y') }}</td>
                    <td class="px-6 py-3.5 whitespace-nowrap">{{ $invoice->due_date->format('d M Y') }}</td>
                    <td class="px-6 py-3.5 whitespace-nowrap"><span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $statusClass }}">{{ $statusName }}</span></td>
                    <td class="px-6 py-3.5 whitespace-nowrap text-right">
                        <span class="font-bold text-gray-900 dark:text-white">{{ $rp($invoice->total) }}</span>
                        @if($invoice->tax > 0)<span class="block text-gray-500 dark:text-gray-400 mt-0.5">{{ $rp($invoice->subtotal) }} before tax</span>@endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
