@extends('layouts.app')

@section('wide')
@endsection

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-white">Vulnerabilities per day</h1>
            <p class="mt-1 text-sm text-slate-400">One chart per product, for the last 30 days, in Europe/Lisbon.</p>
        </div>
        <p class="text-sm text-slate-400">
            @if ($last_run_at)
                Last check: {{ $last_run_at->timezone('Europe/Lisbon')->format('Y-m-d H:i') }}
            @else
                The check has not run yet.
            @endif
        </p>
    </div>

    @if ($rows === [])
        <p class="mt-6 text-sm text-slate-400">
            There are no products yet. <a href="{{ route('products.create') }}" class="text-sky-400">Add a product</a>.
        </p>
    @else
        <div class="dashboard-charts mt-6">
            @foreach ($rows as $row)
                @include('dashboard.chart', ['row' => $row, 'days' => $days])
            @endforeach
        </div>
    @endif
@endsection
