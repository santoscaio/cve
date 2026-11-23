@extends('layouts.app')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-white">Vulnerabilidades por dia</h1>
            <p class="mt-1 text-sm text-slate-400">Um gráfico por produto, nos últimos 30 dias, em Europe/Lisbon.</p>
        </div>
        <p class="text-sm text-slate-400">
            @if ($last_run_at)
                Última consulta: {{ $last_run_at->timezone('Europe/Lisbon')->format('Y-m-d H:i') }}
            @else
                A consulta ainda não correu.
            @endif
        </p>
    </div>

    @if ($rows === [])
        <p class="mt-6 text-sm text-slate-400">
            Ainda não há produtos. <a href="{{ route('products.create') }}" class="text-sky-400">Cadastrar um produto</a>.
        </p>
    @else
        <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
            @foreach ($rows as $row)
                @include('dashboard.chart', ['row' => $row, 'days' => $days])
            @endforeach
        </div>
    @endif
@endsection
