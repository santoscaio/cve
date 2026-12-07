@extends('layouts.app')

@section('content')
    <div class="flex items-center justify-between gap-3">
        <h1 class="text-xl font-semibold text-white">Watched products</h1>
        <a href="{{ route('products.create') }}" class="rounded bg-sky-600 px-3 py-2 text-sm font-medium text-white hover:bg-sky-500">
            New product
        </a>
    </div>
    <div class="mt-6 overflow-hidden rounded-lg border border-slate-800">
        <table class="min-w-full text-left text-sm">
            <thead class="bg-slate-900 text-slate-400">
                <tr>
                    <th class="px-3 py-2 font-medium">Name</th>
                    <th class="px-3 py-2 font-medium">Terms</th>
                    <th class="px-3 py-2 font-medium">Status</th>
                    <th class="px-3 py-2 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($products as $product)
                    <tr class="border-t border-slate-800">
                        <td class="px-3 py-2 text-white">{{ $product->name }}</td>
                        <td class="px-3 py-2 text-slate-300">{{ implode(', ', $product->terms ?? []) }}</td>
                        <td class="px-3 py-2">
                            @if ($product->backfill_status === 'pending')
                                <span class="text-amber-200">Queued</span>
                            @elseif ($product->backfill_status === 'running')
                                <span class="text-sky-300">Searching</span>
                            @else
                                {{ $product->active ? 'Active' : 'Inactive' }}
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right whitespace-nowrap">
                            <a href="{{ route('products.alerts', $product) }}" title="Alerts" aria-label="Alerts" class="inline-flex h-8 w-8 items-center justify-center rounded text-sky-400 hover:bg-slate-800 hover:text-sky-300">
                                <x-icon name="bell" />
                            </a>
                            <a href="{{ route('products.edit', $product) }}" title="Edit" aria-label="Edit" class="ml-1 inline-flex h-8 w-8 items-center justify-center rounded text-slate-300 hover:bg-slate-800 hover:text-white">
                                <x-icon name="edit" />
                            </a>
                            <form method="POST" action="{{ route('products.destroy', $product) }}" class="ml-1 inline" onsubmit="return confirm('Delete this product and its alerts?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="Delete" aria-label="Delete" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded border-0 bg-transparent p-0 text-red-400 hover:bg-red-950 hover:text-red-300">
                                    <x-icon name="trash" />
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
