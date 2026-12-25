@php
    $lists = [
        ['Income that may be counted twice', 'Entered by hand, but it matches an invoice that is already recorded. If it is the same payment, delete the manual entry in the project Finance tab.',
            $checks['duplicates']->map(fn ($r) => [$r['project'], $r['entry']->description . ' matches ' . $r['invoice']->invoice_number, $rp($r['entry']->amount), $budgetUrl($r['project']), 'Open finances'])],
        ['Overdue invoices', 'Past the due date and not paid.',
            $checks['overdue']->map(fn ($r) => [$r['project'], $r['invoice']->invoice_number . ', ' . ($r['invoice']->client?->name ?? 'no client') . ', due ' . $r['invoice']->due_date->format('d M Y'), $rp($r['invoice']->subtotal), route('invoices.show', $r['invoice']), 'Open invoice'])],
        ['Expenses without a receipt', 'Edit the transaction in the project Finance tab to attach one.',
            $checks['no_receipt']->map(fn ($r) => [$r['project'], $r['entries'] . ' ' . Str::plural('expense', $r['entries']), $rp($r['total']), $budgetUrl($r['project']), 'Open finances'])],
        ['Active projects without a budget', 'Edit the project to set one, so overspending shows up.',
            $checks['no_budget']->map(fn ($p) => [$p, '', '', $budgetUrl($p), 'Open project'])],
    ];
@endphp

@if(! $checkCount)
<div class="pf-card pf-empty"><strong>Everything matches</strong>Paid invoices are recorded, and nothing is overdue or missing.</div>
@endif

@if($checks['unrecorded']->isNotEmpty())
<section class="pf-card overflow-hidden">
    <div class="pf-section">
        <h2>Paid invoices not matched to income</h2>
        <p>If you already entered the payment by hand, link it. Recording it again would count the money twice.</p>
    </div>
    <ul class="pf-list">
        @foreach($checks['unrecorded'] as $row)
        <li>
            <div class="flex-1 min-w-0">
                <p><span class="pf-name">{{ $row['project']->name }}</span> <a href="{{ route('invoices.show', $row['invoice']) }}" class="pf-link">{{ $row['invoice']->invoice_number }}</a></p>
                <p class="pf-muted mt-1"><span class="pf-num">{{ $rp($row['invoice']->subtotal) }}</span> before tax, <span class="pf-num">{{ $rp($row['invoice']->total) }}</span> with tax{{ $row['invoice']->paid_at ? ', paid ' . $row['invoice']->paid_at->format('d M Y') : '' }}</p>
            </div>
            <form method="POST" action="{{ route('finance.invoices.record', $row['invoice']) }}" class="flex flex-wrap items-center gap-2">
                @csrf
                @if($row['candidates']->isNotEmpty())
                <select name="budget_entry_id" aria-label="How to match {{ $row['invoice']->invoice_number }}" class="pf-control max-w-xs">
                    @foreach($row['candidates'] as $entry)
                        <option value="{{ $entry->id }}" @selected($entry->id === $row['suggested'])>Link to {{ $rp($entry->amount) }}, {{ $entry->entry_date->format('d M Y') }}, {{ Str::limit($entry->description, 40) }}</option>
                    @endforeach
                    <option value="" @selected(! $row['suggested'])>Record as new income</option>
                </select>
                @endif
                <button type="submit" class="pf-control pf-primary">{{ $row['candidates']->isNotEmpty() ? 'Save match' : 'Record as income' }}</button>
            </form>
        </li>
        @endforeach
    </ul>
</section>
@endif

<div class="pf-grid">
    @foreach($lists as [$heading, $hint, $items])
        @if($items->isNotEmpty())
        <section class="pf-card overflow-hidden">
            <div class="pf-section">
                <h2>{{ $heading }}</h2>
                <p>{{ $hint }}</p>
            </div>
            <ul class="pf-list max-h-80 overflow-y-auto">
                @foreach($items as [$project, $detail, $amount, $url, $action])
                <li>
                    <div class="flex-1 min-w-0">
                        <p class="pf-name truncate">{{ $project->name }}</p>
                        @if($detail)<p class="pf-muted mt-0.5">{{ $detail }}</p>@endif
                    </div>
                    @if($amount)<span class="pf-num font-bold">{{ $amount }}</span>@endif
                    @if($url)<a href="{{ $url }}" class="pf-link">{{ $action }}</a>@endif
                </li>
                @endforeach
            </ul>
        </section>
        @endif
    @endforeach
</div>
<p class="pf-muted text-xs">This list covers all time, whatever period you chose.</p>
