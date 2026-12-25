@extends('layouts.app')

@section('title', 'Project Finance')
@section('page-title', 'Project Finance')

@push('head')
    @include('finance._styles')
@endpush

@section('content')
@php
    $hasActivity = $totals['income'] || $totals['expenses'];
    $rp = fn ($n) => ($n < 0 ? '-' : '') . 'Rp ' . number_format(abs($n), 0, ',', '.');
    $tone = fn ($n) => $n < 0 ? 'pf-bad' : ($n > 0 ? 'pf-good' : '');
    // Admin yang bukan anggota project tidak bisa membuka tab Finance-nya (ProjectPolicy::view).
    $budgetUrl = fn ($project) => auth()->user()->can('view', $project) ? route('projects.tab', [$project, 'finance']) : null;
@endphp
<div class="pf space-y-6 pt-5 pb-8">
    <header class="pf-head">
        <div>
            <h1>Project Finance</h1>
            <p class="pf-muted text-sm mt-1">What every project earns and costs, before tax. Payroll and other HRIS costs are not included.</p>
        </div>
        @if($tab === 'profit')
        <form method="GET" action="{{ route('finance.index') }}" class="pf-tools">
            <select name="period" aria-label="Period" onchange="this.form.submit()" class="pf-control">
                @foreach($periods as $value => $name)
                    <option value="{{ $value }}" @selected($period === $value)>{{ $name }}</option>
                @endforeach
            </select>
            <a href="{{ route('finance.export', ['period' => $period]) }}" class="pf-control">Export Excel</a>
        </form>
        @endif
    </header>

    <nav class="pf-tabs" aria-label="Project finance views">
        <a href="{{ route('finance.index', ['period' => $period]) }}" @if($tab === 'profit') aria-current="page" @endif>Profit and loss</a>
        <a href="{{ route('finance.index', ['tab' => 'review', 'period' => $period]) }}" @if($tab === 'review') aria-current="page" @endif>Needs review @if($checkCount)<span class="pf-count">{{ $checkCount }}</span>@endif</a>
    </nav>

    @includeWhen($tab === 'profit', 'finance._profit')
    @includeWhen($tab === 'review', 'finance._review')
</div>
@endsection
