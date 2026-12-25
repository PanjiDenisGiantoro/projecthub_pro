{{-- Halaman anggaran project; dirender di tab Finance (projects/show). --}}
<div x-data class="space-y-6">

    {{-- ============================================================
    1. SUMMARY KPI CARDS (BORDERLESS & MODERN)
    ============================================================ --}}
    @php
        $rp = fn ($n) => ($n < 0 ? '-' : '') . 'Rp ' . number_format(abs($n), 0, ',', '.');
        $hasBudget = $summary['budget'] > 0;
        $groups = [
            'Budget' => [
                ['Total Budget', $hasBudget ? $rp($summary['budget']) : 'Not set', 'Spending limit for this project', 'text-gray-900 dark:text-white'],
                ['Expenses', $rp($summary['expenses']), 'Total costs spent', 'text-rose-600 dark:text-rose-400'],
                ['Remaining Budget', $hasBudget ? $rp($summary['balance']) : '—', ! $hasBudget ? 'Set a budget to track this' : ($summary['balance'] < 0 ? 'Over the budget limit' : 'Budget minus expenses'), $hasBudget && $summary['balance'] < 0 ? 'text-red-600 dark:text-red-400' : 'text-indigo-600 dark:text-indigo-400'],
            ],
            'Profit & Loss' => [
                ['Income', $rp($summary['income']), 'Payments received, before tax', 'text-emerald-600 dark:text-emerald-400'],
                ['Awaiting Payment', $rp($summary['outstanding']), 'Invoices sent but not paid, before tax', 'text-amber-600 dark:text-amber-400'],
                [$summary['cash_flow'] < 0 ? 'Loss' : 'Profit', $rp($summary['cash_flow']), 'Income minus expenses', $summary['cash_flow'] < 0 ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400'],
            ],
        ];
    @endphp
    @foreach($groups as $group => $cards)
        <section>
            <div class="flex items-center justify-between gap-3 mb-3">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">{{ $group }}</h3>
                @if($group === 'Budget' && ! auth()->user()->hasRole('client'))
                    <button type="button" @click="$dispatch('budget-create')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl transition cursor-pointer">+ Add Transaction</button>
                @endif
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                @foreach($cards as [$label, $value, $hint, $color])
                    <div class="bg-white dark:bg-gray-850 rounded-2xl p-5">
                        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 mb-2">{{ $label }}</p>
                        <p class="text-xl font-black tracking-tight {{ $color }}">{{ $value }}</p>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">{{ $hint }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach

    {{-- ============================================================
    2. BUDGET USAGE PROGRESS BAR
    ============================================================ --}}
    @if($summary['budget'] > 0)
    <div class="bg-white dark:bg-gray-850 rounded-2xl p-5">
        <div class="flex items-center justify-between text-xs mb-3">
            <div class="flex items-center gap-2">
                <span class="font-bold text-gray-800 dark:text-gray-200">Budget Usage</span>
                <span class="text-[11px] px-2 py-0.5 rounded-full font-semibold {{ $summary['percent'] >= 90 ? 'bg-red-50 text-red-600 dark:bg-red-950/50 dark:text-red-400' : ($summary['percent'] >= 70 ? 'bg-amber-50 text-amber-600 dark:bg-amber-950/50 dark:text-amber-400' : 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400') }}">
                    {{ $summary['percent'] >= 100 ? 'Overbudget' : ($summary['percent'] >= 80 ? 'Almost Used Up' : 'Within Safe Limit') }}
                </span>
            </div>
            <span class="font-extrabold text-sm {{ $summary['percent'] >= 90 ? 'text-red-600 dark:text-red-400' : ($summary['percent'] >= 70 ? 'text-amber-600 dark:text-amber-400' : 'text-blue-600 dark:text-blue-400') }}">
                {{ $summary['percent'] }}%
            </span>
        </div>
        <div class="w-full bg-gray-100 dark:bg-gray-800 rounded-full h-3 overflow-hidden">
            <div class="h-3 rounded-full transition-all duration-500 {{ $summary['percent'] >= 90 ? 'bg-red-500' : ($summary['percent'] >= 70 ? 'bg-amber-500' : 'bg-blue-600') }}"
                 style="width: {{ min(100, $summary['percent']) }}%"></div>
        </div>
    </div>
    @endif

    @if($canSeeInvoices)
    <nav class="inline-flex items-center gap-1 bg-gray-100 dark:bg-gray-800 p-1 rounded-xl" aria-label="Finance sections">
        @foreach(['transactions' => 'Transactions', 'invoices' => "Invoices ({$invoices->count()})"] as $value => $name)
            <a href="{{ route('projects.tab', [$project, 'finance', 'section' => $value === 'invoices' ? 'invoices' : null]) }}" @if($section === $value) aria-current="page" @endif
               class="px-4 py-2 rounded-lg text-xs transition {{ $section === $value ? 'bg-white dark:bg-gray-700 text-blue-600 dark:text-blue-400 font-bold' : 'font-semibold text-gray-500 dark:text-gray-400 hover:text-gray-800' }}">{{ $name }}</a>
        @endforeach
    </nav>
    @endif

    @php
        $canEdit = ! auth()->user()->hasRole('client');
    @endphp
    @if($section === 'invoices')
        @include('budget._invoices')
    @else
    {{-- ============================================================
    3. EXPENSES BY CATEGORY
    ============================================================ --}}
    @php
        $chartColors = ['#3B82F6', '#F59E0B', '#EF4444', '#10B981', '#8B5CF6', '#F97316', '#06B6D4', '#EC4899'];
    @endphp
    @if($byCategory->isNotEmpty())
    <div class="bg-white dark:bg-gray-850 rounded-2xl p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Expenses by Category</h3>
            <span class="text-[11px] text-gray-500 dark:text-gray-400 font-medium">{{ $byCategory->count() }} {{ Str::plural('category', $byCategory->count()) }}</span>
        </div>
        <div class="flex flex-col md:flex-row items-center gap-6">
            <div class="w-56 shrink-0"><canvas id="categoryChart" class="cursor-pointer"></canvas></div>
            <ul class="w-full flex-1 min-w-0 space-y-1 max-h-60 overflow-y-auto">
                @foreach($byCategory as $category => $total)
                    <li>
                        <a href="{{ request()->fullUrlWithQuery(['category' => $category, 'type' => null, 'page' => null]) }}" title="Show {{ $category }} transactions"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background: {{ $chartColors[$loop->index % count($chartColors)] }}"></span>
                            <span class="flex-1 min-w-0 truncate font-semibold text-gray-700 dark:text-gray-300">{{ $category }}</span>
                            <span class="font-bold text-gray-900 dark:text-white whitespace-nowrap">{{ $rp($total) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    {{-- ============================================================
    4. ENTRIES TABLE & CUSTOM PAGINATION (ALA TASK / PROJECT)
    ============================================================ --}}
    <div class="bg-white dark:bg-gray-850 rounded-2xl overflow-hidden">
        <div class="px-6 py-4.5 flex items-center justify-between flex-wrap gap-3">
            <div class="flex items-center gap-2.5">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Transactions</h3>
                <span class="text-xs text-gray-400 dark:text-gray-500 font-medium">({{ $entries->total() }} entries)</span>
                @foreach(['category' => 'Category', 'label' => 'Label'] as $filterKey => $filterName)
                @if(request($filterKey))
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300">
                    {{ $filterName }}: {{ request($filterKey) }}
                    <a href="{{ request()->fullUrlWithQuery([$filterKey => null, 'page' => null]) }}" class="hover:text-blue-900 dark:hover:text-blue-100 ml-1 text-xs" title="Clear filter" aria-label="Clear {{ strtolower($filterName) }} filter">✕</a>
                </span>
                @endif
                @endforeach
            </div>
            <nav class="inline-flex items-center gap-1 bg-gray-100 dark:bg-gray-800 p-1 rounded-xl" aria-label="Filter transaksi">
                @foreach(['' => 'Semua', 'income' => 'Pemasukan', 'expense' => 'Pengeluaran'] as $value => $label)
                    @php($isActive = $typeFilter === $value)
                    <a href="{{ request()->fullUrlWithQuery(['type' => $value ?: null, 'page' => null]) }}" @if($isActive) aria-current="true" @endif
                       class="px-3.5 py-1.5 rounded-lg text-xs transition {{ $isActive ? 'bg-white dark:bg-gray-700 text-blue-600 dark:text-blue-400 font-bold' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800' }}">{{ $label }}</a>
                @endforeach
            </nav>
        </div>

        @if($entries->isEmpty())
        <div class="text-center py-16 text-gray-400 dark:text-gray-500">
            <div class="w-12 h-12 rounded-2xl bg-gray-50 dark:bg-gray-800 flex items-center justify-center mx-auto mb-3 text-gray-300 dark:text-gray-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <p class="font-semibold text-sm text-gray-600 dark:text-gray-300">
                {{ request('category') || request('label') ? 'No transactions match this filter' : (['income' => 'No income yet', 'expense' => 'No expenses yet'][$typeFilter] ?? 'No transactions yet') }}
            </p>
            <p class="text-xs text-gray-400 mt-1">Record expenses or income to track the project's finances.</p>
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="text-gray-400 dark:text-gray-500 font-semibold uppercase text-[11px] tracking-wider border-b border-gray-100 dark:border-gray-800">
                    <tr>
                        <th class="px-6 py-3.5">Date</th>
                        <th class="px-6 py-3.5">Description</th>
                        <th class="px-6 py-3.5">Category</th>
                        <th class="px-6 py-3.5 text-right">Amount</th>
                        <th class="px-6 py-3.5">By</th>
                        @if(!auth()->user()->hasRole('client'))
                        <th class="px-6 py-3.5 text-right">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-gray-800 text-gray-700 dark:text-gray-300 font-medium">
                    @foreach($entries as $entry)
                    <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/40 transition-colors">
                        <td class="px-6 py-3.5 whitespace-nowrap text-gray-500 dark:text-gray-400">
                            {{ $entry->entry_date->format('d M Y') }}
                        </td>
                        <td class="px-6 py-3.5">
                            <p class="font-semibold text-gray-900 dark:text-white">{{ $entry->description }}</p>
                            @if($entry->label)
                                <a href="{{ request()->fullUrlWithQuery(['label' => $entry->label, 'page' => null]) }}" title="Show all transactions with this label"
                                   class="inline-block max-w-xs truncate px-2 py-0.5 mt-1 rounded-full text-[11px] font-semibold bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400">{{ $entry->label }}</a>
                            @endif
                            @if($entry->invoice_id && auth()->user()->can('access invoices'))
                                <a href="{{ route('invoices.show', $entry->invoice_id) }}" class="text-[11px] text-blue-600 hover:underline font-mono mt-0.5">{{ $entry->reference }}</a>
                            @elseif($entry->reference)
                                <p class="text-[11px] text-gray-400 dark:text-gray-500 font-mono mt-0.5">{{ $entry->reference }}</p>
                            @endif
                            @if($entry->attachment_path)
                                <a href="{{ route('budget.attachment', [$project, $entry]) }}" target="_blank" rel="noopener" title="{{ $entry->attachment_name }}"
                                   class="block max-w-xs truncate text-[11px] text-blue-600 dark:text-blue-400 hover:underline mt-0.5">&#128206; {{ $entry->attachment_name }}</a>
                            @endif
                        </td>
                        <td class="px-6 py-3.5 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-[11px] font-semibold bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">
                                {{ $entry->category }}
                            </span>
                        </td>
                        <td class="px-6 py-3.5 whitespace-nowrap text-right font-bold text-[13px] {{ $entry->type === 'income' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                            {{ $entry->type === 'income' ? '+' : '-' }} Rp {{ number_format($entry->amount, 0, ',', '.') }}
                        </td>
                        <td class="px-6 py-3.5 whitespace-nowrap text-gray-500 dark:text-gray-400">
                            <div class="flex items-center gap-2">
                                <div class="w-6 h-6 rounded-full bg-blue-100 dark:bg-blue-900 text-blue-700 dark:text-blue-300 flex items-center justify-center font-bold text-[10px]">
                                    {{ strtoupper(substr($entry->creator?->name ?? 'U', 0, 1)) }}
                                </div>
                                <span class="truncate max-w-[120px]">{{ $entry->creator?->name ?? '—' }}</span>
                            </div>
                        </td>
                        @if(!auth()->user()->hasRole('client'))
                        <td class="px-6 py-3.5 whitespace-nowrap text-right">
                            @if($entry->invoice_id)
                                <span class="text-[11px] text-gray-500 dark:text-gray-400" title="Recorded automatically from a paid invoice">From invoice</span>
                            @else
                            @php($editData = [
                                'url' => route('budget.update', [$project, $entry]),
                                'label' => $entry->label ?? '',
                                'batchSize' => $entry->batch_id ? ($batchSizes[$entry->batch_id] ?? 1) : 1,
                                'type' => $entry->type,
                                'entry_date' => $entry->entry_date->format('Y-m-d'),
                                'category' => $entry->category,
                                'amount' => (float) $entry->amount,
                                'reference' => $entry->reference ?? '',
                                'description' => $entry->description,
                                'attachment' => $entry->attachment_name,
                            ])
                            <button type="button" @click="$dispatch('budget-edit', {{ Js::from($editData) }})" title="Edit transaction" aria-label="Edit {{ $entry->description }}"
                                    class="p-1.5 text-gray-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-950/40 rounded-lg transition-colors cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </button>
                            <form method="POST" action="{{ route('budget.destroy', [$project, $entry]) }}"
                                  data-confirm-delete="{{ $entry->description }}" class="inline-block">
                                @csrf @method('DELETE')
                                <button type="submit"
                                        class="p-1.5 text-gray-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-lg transition-colors cursor-pointer"
                                        title="Delete transaction">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </form>
                            @endif
                        </td>
                        @endif
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- ── 5. Bottom Pagination Bar (Mengikuti Custom Style Task & Project) ─── --}}
        <div class="px-6 py-4 border-t border-gray-50 dark:border-gray-800 flex flex-col sm:flex-row items-center justify-between gap-4">
            {{-- Left: Showing entries & Custom Show per page dropdown --}}
            <div class="flex items-center gap-4 text-xs text-gray-500 dark:text-gray-400">
                <span>
                    Showing <strong class="font-bold text-gray-900 dark:text-white">{{ $entries->firstItem() ?? 0 }}</strong> to <strong class="font-bold text-gray-900 dark:text-white">{{ $entries->lastItem() ?? 0 }}</strong> of <strong class="font-bold text-gray-900 dark:text-white">{{ $entries->total() }}</strong> entries
                </span>
                <div class="flex items-center gap-2">
                    <span class="text-xs text-gray-400">Show:</span>
                    <div class="relative" x-data="{ open: false }">
                        <button type="button" @click="open = !open" @click.away="open = false"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-750 border border-gray-200/90 dark:border-gray-700 rounded-xl text-xs font-bold text-gray-700 dark:text-gray-200 transition cursor-pointer shadow-2xs">
                            <span class="text-blue-600 dark:text-blue-400">{{ request('per_page', 10) }}</span>
                            <span class="text-gray-400 font-normal">/ page</span>
                            <svg class="w-3 h-3 text-gray-400 transition-transform duration-150" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div x-show="open" x-cloak
                             class="absolute bottom-full mb-1.5 left-0 min-w-[110px] bg-white dark:bg-gray-800 border border-gray-200/90 dark:border-gray-700 rounded-xl shadow-xl p-1 z-40 space-y-0.5">
                            @foreach([10, 25, 50, 100] as $num)
                                <a href="{{ request()->fullUrlWithQuery(['per_page' => $num, 'page' => 1]) }}"
                                   class="w-full text-left px-2.5 py-1.5 rounded-lg text-xs flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700 transition cursor-pointer {{ (int) request('per_page', 10) === $num ? 'text-blue-600 dark:text-blue-400 font-bold bg-blue-50/60 dark:bg-blue-950/40' : 'text-gray-700 dark:text-gray-300' }}">
                                    <span>{{ $num }} / page</span>
                                    @if((int) request('per_page', 10) === $num)
                                        <svg class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="m4.5 12.75 6 6 9-13.5"/>
                                        </svg>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right: Custom Pagination Buttons --}}
            @if ($entries->hasPages())
                <nav role="navigation" aria-label="Pagination Navigation" class="flex items-center gap-1">
                    {{-- Previous Page Link --}}
                    @if ($entries->onFirstPage())
                        <span class="px-3 py-1.5 text-xs font-semibold text-gray-300 dark:text-gray-600 cursor-not-allowed flex items-center gap-1">
                            &lsaquo; Prev
                        </span>
                    @else
                        <a href="{{ $entries->previousPageUrl() }}" class="px-3 py-1.5 text-xs font-semibold text-gray-600 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400 transition flex items-center gap-1">
                            &lsaquo; Prev
                        </a>
                    @endif

                    {{-- Pagination Numbers --}}
                    @foreach ($entries->getUrlRange(1, $entries->lastPage()) as $page => $url)
                        @if ($page == $entries->currentPage())
                            <span class="w-7 h-7 rounded-lg bg-blue-600 text-white font-bold flex items-center justify-center text-xs shadow-2xs">
                                {{ $page }}
                            </span>
                        @elseif ($page <= 3 || $page >= $entries->lastPage() - 1 || abs($page - $entries->currentPage()) <= 1)
                            <a href="{{ $url }}" class="w-7 h-7 rounded-lg text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 font-semibold flex items-center justify-center text-xs transition">
                                {{ $page }}
                            </a>
                        @elseif ($page == 4 && $entries->currentPage() > 4)
                            <span class="w-7 h-7 flex items-center justify-center text-xs text-gray-400 font-bold">&hellip;</span>
                        @elseif ($page == $entries->lastPage() - 2 && $entries->currentPage() < $entries->lastPage() - 3)
                            <span class="w-7 h-7 flex items-center justify-center text-xs text-gray-400 font-bold">&hellip;</span>
                        @endif
                    @endforeach

                    {{-- Next Page Link --}}
                    @if ($entries->hasMorePages())
                        <a href="{{ $entries->nextPageUrl() }}" class="px-3 py-1.5 text-xs font-semibold text-gray-600 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400 transition flex items-center gap-1">
                            Next &rsaquo;
                        </a>
                    @else
                        <span class="px-3 py-1.5 text-xs font-semibold text-gray-300 dark:text-gray-600 cursor-not-allowed flex items-center gap-1">
                            Next &rsaquo;
                        </span>
                    @endif
                </nav>
            @endif
        </div>
        @endif
    </div>

    @endif {{-- /section --}}

    @if($canEdit)
        @include('budget._transaction_modal')
    @endif
</div>

@push('scripts')
<script>
@if($section === 'transactions' && $byCategory->isNotEmpty())
var categoryLabels = @json($byCategory->keys());
var categoryChart = new Chart(document.getElementById('categoryChart'), {
    type: 'doughnut',
    data: {
        labels: categoryLabels,
        datasets: [{
            data: @json($byCategory->values()),
            backgroundColor: @json($chartColors),
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false }
        },
        onClick: function (evt) {
            var points = categoryChart.getElementsAtEventForMode(evt, 'nearest', { intersect: true }, true);
            if (!points.length) return;
            var category = categoryLabels[points[0].index];
            var url = new URL(window.location.href);
            url.searchParams.set('category', category);
            url.searchParams.delete('type');
            url.searchParams.delete('page');
            window.location.href = url.toString();
        }
    }
});
@endif
</script>
@endpush
