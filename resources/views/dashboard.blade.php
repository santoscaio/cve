@extends('layouts.app')

@section('wide')
@endsection

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-semibold text-white">Vulnerabilities per day</h1>
        <p class="text-sm text-slate-400">
            @if ($last_run_at)
                Last check: {{ $last_run_at->timezone(config('app.timezone'))->format('Y-m-d H:i') }}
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
