@if($checks['unrecorded']->isNotEmpty())
<div class="pf-notice">
    <span>{{ $checks['unrecorded']->count() }} paid {{ Str::plural('invoice', $checks['unrecorded']->count()) }} worth {{ $rp($checks['unrecorded']->sum(fn ($row) => $row['invoice']->subtotal)) }} {{ $checks['unrecorded']->count() === 1 ? 'is' : 'are' }} not matched to income yet, so profit may be too low.</span>
    <a href="{{ route('finance.index', ['tab' => 'review', 'period' => $period]) }}">Match {{ Str::plural('invoice', $checks['unrecorded']->count()) }}</a>
</div>
@endif

{{-- Laporan laba rugi. Warna di angka sekaligus jadi legenda grafik di bawahnya. --}}
<section class="pf-card" aria-label="Profit and loss, {{ $periods[$period] }}">
    <dl class="pf-sum">
        <div>
            <dt><span class="pf-key" style="background:var(--income)"></span>Income</dt>
            <dd class="pf-num">{{ $rp($totals['income']) }}</dd>
        </div>
        <span class="pf-op" aria-hidden="true">&minus;</span>
        <div>
            <dt><span class="pf-key" style="background:var(--expense)"></span>Expenses</dt>
            <dd class="pf-num">{{ $rp($totals['expenses']) }}</dd>
        </div>
        <span class="pf-op pf-op-eq" aria-hidden="true">=</span>
        <div class="pf-result {{ $totals['profit'] < 0 ? 'is-bad' : ($totals['profit'] > 0 ? 'is-good' : '') }}">
            <dt><span class="pf-key-line"></span>{{ $totals['profit'] < 0 ? 'Loss' : 'Profit' }}, {{ strtolower($periods[$period]) }}</dt>
            <dd class="pf-num {{ $tone($totals['profit']) }}">{{ $rp($totals['profit']) }}</dd>
            @if($totals['margin'] !== null)<p>{{ $totals['margin'] }}% of income</p>@endif
        </div>
    </dl>

    @if($hasActivity)
    <div class="pf-chart">
        <div class="pf-chart-box"><canvas id="profitChart" role="img" aria-label="Income, expenses and profit over time. The same figures are in the table below."></canvas></div>
        <details class="mt-4">
            <summary>Show the figures</summary>
            <div class="overflow-x-auto mt-3">
                <table class="pf-table is-compact">
                    <thead><tr><th>Period</th><th>Income</th><th>Expenses</th><th>Profit or loss</th></tr></thead>
                    <tbody>
                        @foreach($months as $month)
                        <tr>
                            <td>{{ $month['label'] }}</td>
                            <td class="pf-num">{{ $rp($month['income']) }}</td>
                            <td class="pf-num">{{ $rp($month['expenses']) }}</td>
                            <td class="pf-num font-semibold {{ $tone($month['profit']) }}">{{ $rp($month['profit']) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    </div>
    @else
    <div class="pf-empty"><strong>Nothing recorded in this period</strong>Add income and expenses in a project's Finance tab, or choose another period.</div>
    @endif

    @if($totals['awaiting'] > 0)
    <p class="pf-foot"><strong class="pf-num">{{ $rp($totals['awaiting']) }}</strong> is invoiced but not paid yet. If all of it comes in, the {{ $totals['projected'] < 0 ? 'loss' : 'profit' }} becomes <strong class="pf-num">{{ $rp($totals['projected']) }}</strong>.</p>
    @endif
</section>

<div class="pf-trio">
    <section class="pf-card">
        <h2>Total budget</h2>
        @if($budget['percent'] !== null)
        <p class="pf-hint">All time, for {{ $budget['projects'] }} {{ Str::plural('project', $budget['projects']) }} with a budget</p>
        <p class="pf-big pf-num">{{ $rp($budget['total']) }}</p>
        <div class="pf-stack" aria-hidden="true"><i style="width:{{ min(100, $budget['percent']) }}%;background:{{ $budget['percent'] > 100 ? 'var(--bad-bar)' : 'var(--accent)' }}"></i></div>
        <dl class="pf-rows">
            <div><dt>Used ({{ $budget['percent'] }}%)</dt><dd class="pf-num">{{ $rp($budget['used']) }}</dd></div>
            <div><dt>{{ $budget['remaining'] < 0 ? 'Over budget' : 'Remaining' }}</dt><dd class="pf-num {{ $budget['remaining'] < 0 ? 'pf-bad' : '' }}">{{ $rp(abs($budget['remaining'])) }}</dd></div>
            @if($budget['over_count'] && abs($budget['over_amount'] + $budget['remaining']) > 0.01)
            <div><dt>{{ $budget['over_count'] }} {{ Str::plural('project', $budget['over_count']) }} over budget by</dt><dd class="pf-num pf-bad">{{ $rp($budget['over_amount']) }}</dd></div>
            @endif
        </dl>
        @else
        <p class="pf-muted text-sm mt-4">No project has a budget yet. Edit a project to set one.</p>
        @endif
    </section>

    <section class="pf-card">
        <h2>Invoices sent</h2>
        <p class="pf-hint">Issued in this period, before tax</p>
        @if($billing['total'] > 0)
        @php
            $billingParts = [['Paid', 'paid', 'var(--income)', ''], ['Waiting for payment', 'waiting', 'var(--muted)', ''], ['Overdue', 'overdue', 'var(--bad-bar)', 'pf-bad']];
        @endphp
        <p class="pf-big pf-num">{{ $rp($billing['total']) }}</p>
        <div class="pf-stack" aria-hidden="true">@foreach($billingParts as [, $part, $color])@if($billing[$part])<i style="flex:{{ $billing[$part] / $billing['total'] }};background:{{ $color }}"></i>@endif @endforeach</div>
        <dl class="pf-rows">
            @foreach($billingParts as [$name, $part, $color, $class])
            <div><span class="pf-key" style="background:{{ $color }}"></span><dt>{{ $name }}</dt><dd class="pf-num {{ $billing[$part] ? $class : '' }}">{{ $rp($billing[$part]) }}</dd></div>
            @endforeach
        </dl>
        @else
        <p class="pf-muted text-sm mt-4">No invoices were sent in this period.</p>
        @endif
    </section>

    <section class="pf-card">
        <h2>Biggest expenses</h2>
        <p class="pf-hint">By category, in this period</p>
        @if($categories->isNotEmpty())
        <ul class="mt-3">
            @foreach($categories->take(5) as $category => $amount)
            <li class="pf-cat">
                <div><span class="min-w-0 truncate" title="{{ $category }}">{{ $category }}</span><strong class="pf-num">{{ $rp($amount) }}</strong></div>
                <span class="pf-meter" aria-hidden="true"><i style="width:{{ $categories->first() > 0 ? round($amount / $categories->first() * 100, 1) : 0 }}%"></i></span>
            </li>
            @endforeach
        </ul>
        @if($categories->count() > 5)<p class="pf-hint mt-2">{{ $categories->count() - 5 }} more, {{ $rp($categories->slice(5)->sum()) }} in total</p>@endif
        @else
        <p class="pf-muted text-sm mt-4">No expenses in this period.</p>
        @endif
    </section>
</div>

@php
    [$activeRows, $idleRows] = $projects->partition(fn ($row) => $row['income'] || $row['expenses'] || $row['awaiting']);
    $largest = max(1, $activeRows->max(fn ($row) => abs($row['profit'])) ?? 1);
@endphp
<section class="pf-card overflow-hidden">
    <div class="pf-section">
        <h2>By project</h2>
        <p>Bars to the right of the line are profit, to the left are losses. Budget used covers the whole project, not just this period.</p>
    </div>
    @if($activeRows->isNotEmpty())
    <div class="overflow-x-auto">
        <table class="pf-table">
            <thead><tr>
                <th>Project</th><th><span class="sr-only">Profit or loss bar</span></th><th>Profit or loss</th><th>Income</th><th>Expenses</th><th>Not paid yet</th><th>If paid</th><th>Budget used</th>
            </tr></thead>
            <tbody>
                @foreach($activeRows as $row)
                <tr>
                    <td>@if($url = $budgetUrl($row['project']))<a href="{{ $url }}" class="pf-name">{{ $row['project']->name }}</a>@else<span class="pf-name">{{ $row['project']->name }}</span>@endif</td>
                    <td><span class="pf-bar" aria-hidden="true">@if($row['profit'])<i class="{{ $row['profit'] < 0 ? 'down' : 'up' }}" style="width:{{ max(1, round(abs($row['profit']) / $largest * 49, 1)) }}%"></i>@endif</span></td>
                    <td class="pf-num">
                        <span class="font-bold {{ $tone($row['profit']) }}">{{ $rp($row['profit']) }}</span>
                        @if($row['margin'] !== null)<span class="block pf-muted text-xs">{{ $row['margin'] }}% of income</span>@endif
                    </td>
                    <td class="pf-num">{{ $rp($row['income']) }}</td>
                    <td class="pf-num">{{ $rp($row['expenses']) }}</td>
                    <td class="pf-num">{{ $row['awaiting'] ? $rp($row['awaiting']) : '–' }}</td>
                    <td class="pf-num">{{ $row['awaiting'] ? $rp($row['projected']) : '–' }}</td>
                    <td class="pf-num">
                        @if($row['budget_used'] === null)<span class="pf-muted">Not set</span>
                        @else
                            <span class="{{ $row['budget_used'] > 100 ? 'pf-bad font-bold' : '' }}">{{ $row['budget_used'] }}%{{ $row['budget_used'] > 100 ? ', over' : '' }}</span>
                            <span class="pf-meter" aria-hidden="true"><i class="{{ $row['budget_used'] > 100 ? 'over' : '' }}" style="width:{{ min(100, $row['budget_used']) }}%"></i></span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
            @if($activeRows->count() > 1)
            <tfoot><tr>
                <td>Total</td><td></td>
                <td class="pf-num {{ $tone($totals['profit']) }}">{{ $rp($totals['profit']) }}</td>
                <td class="pf-num">{{ $rp($totals['income']) }}</td>
                <td class="pf-num">{{ $rp($totals['expenses']) }}</td>
                <td class="pf-num">{{ $rp($totals['awaiting']) }}</td>
                <td class="pf-num">{{ $rp($totals['projected']) }}</td>
                <td></td>
            </tr></tfoot>
            @endif
        </table>
    </div>
    @else
    <div class="pf-empty"><strong>No project has figures in this period</strong>Choose another period to see earlier activity.</div>
    @endif
    @if($idleRows->isNotEmpty())
    <details class="pf-foot">
        <summary>{{ $idleRows->count() }} {{ Str::plural('project', $idleRows->count()) }} without income or expenses in this period</summary>
        <p class="mt-2">@foreach($idleRows as $row)@if($url = $budgetUrl($row['project']))<a href="{{ $url }}" class="pf-link">{{ $row['project']->name }}</a>@else{{ $row['project']->name }}@endif{{ $loop->last ? '' : ', ' }}@endforeach</p>
    </details>
    @endif
</section>
<p class="pf-muted text-xs">Invoices without a project are not included.</p>

@if($hasActivity)
@push('scripts')
<script>
(function () {
    const months = @json($months);
    const root = document.documentElement;
    const host = document.querySelector('.pf');
    const isDark = () => root.getAttribute('data-mode') === 'dark';
    const rp = (n) => (n < 0 ? '-' : '') + 'Rp ' + Math.abs(n).toLocaleString('id-ID');
    const short = (n) => {
        const [div, unit] = Math.abs(n) >= 1e9 ? [1e9, ' M'] : Math.abs(n) >= 1e6 ? [1e6, ' jt'] : Math.abs(n) >= 1e3 ? [1e3, ' rb'] : [1, ''];
        return (n / div).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + unit;
    };
    const names = { income: 'Income', expenses: 'Expenses', profit: 'Profit or loss' };
    let chart;
    const draw = (animate) => {
        const css = getComputedStyle(host);
        const v = (name) => css.getPropertyValue(name).trim();
        const font = { family: getComputedStyle(document.body).fontFamily, size: 12 };
        // Pemasukan naik dan pengeluaran turun dari garis nol, di kolom yang sama (grouped: false).
        const bar = (key, color, sign) => ({ type: 'bar', label: names[key], data: months.map((m) => sign * m[key]), backgroundColor: v(color), maxBarThickness: 24,
            borderRadius: 4, grouped: false, order: 2 });
        const dots = months.map((m) => v(m.profit < 0 ? '--bad' : m.profit > 0 ? '--good' : '--ink'));
        chart?.destroy();
        chart = new Chart(document.getElementById('profitChart'), {
            data: {
                labels: months.map((m) => m.label),
                datasets: [
                    bar('income', '--income', 1),
                    bar('expenses', '--expense', -1),
                    // Bulan yang belum terjadi tidak digambar sebagai laba nol.
                    { type: 'line', label: names.profit, data: months.map((m) => m.future ? null : m.profit), borderColor: v('--ink'), backgroundColor: v('--ink'), pointBackgroundColor: dots,
                      borderWidth: 2, pointRadius: 5, pointHoverRadius: 7, pointBorderColor: v('--card'), pointBorderWidth: 2, order: 1 },
                ],
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                animation: animate && !matchMedia('(prefers-reduced-motion: reduce)').matches ? { duration: 500 } : false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: { backgroundColor: isDark() ? '#2a1b4d' : '#111827', padding: 12, cornerRadius: 10, boxPadding: 6, usePointStyle: true,
                        titleFont: { ...font, weight: 600 }, bodyFont: font, callbacks: { label: (item) => `${item.dataset.label}: ${rp(item.dataset.type === 'bar' ? Math.abs(item.parsed.y) : item.parsed.y)}` } },
                },
                scales: {
                    x: { border: { display: false }, grid: { display: false }, ticks: { color: v('--muted'), font, maxRotation: 0, autoSkipPadding: 12 } },
                    y: { border: { display: false }, ticks: { color: v('--muted'), font, maxTicksLimit: 6, callback: short },
                         grid: { color: (ctx) => ctx.tick.value === 0 ? v('--muted') : v('--line') } },
                },
            },
        });
    };
    draw(true);
    let dark = isDark();
    new MutationObserver(() => {
        if (dark !== isDark()) { dark = !dark; draw(false); }
    }).observe(root, { attributes: true, attributeFilter: ['data-mode'] });
})();
</script>
@endpush
@endif
