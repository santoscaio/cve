@extends('layouts.app')

@section('content')
    <div class="flex items-center justify-between gap-3">
        <h1 class="text-xl font-semibold text-white">Watched products</h1>
        <a href="{{ route('products.create') }}" class="rounded bg-sky-600 px-3 py-2 text-sm font-medium text-white hover:bg-sky-500">
            New product
        </a>
    </div>
    @if ($errors->any())
        <p class="mt-4 text-sm text-red-400">{{ $errors->first() }}</p>
    @endif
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
                            <button type="button" title="Delete" aria-label="Delete"
                                data-remove-product
                                data-remove-action="{{ route('products.destroy', $product) }}"
                                data-remove-name="{{ $product->name }}"
                                class="ml-1 inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded border-0 bg-transparent p-0 text-red-400 hover:bg-red-950 hover:text-red-300">
                                <x-icon name="trash" />
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <dialog id="remove-product-dialog" class="fixed inset-0 m-auto h-fit w-[min(28rem,calc(100%-2rem))] rounded-lg border border-slate-700 bg-slate-900 p-0 text-slate-100 shadow-2xl backdrop:bg-slate-950/80">
        <form method="POST" action="{{ route('products.index') }}" class="p-5">
            @csrf
            @method('DELETE')
            <h2 class="text-lg font-semibold text-white">Delete product</h2>
            <p data-remove-prompt class="mt-2 text-sm text-slate-300">Are you sure? Type the name to confirm.</p>
            <label for="remove-product-name" class="mt-4 block text-sm text-slate-300">Name</label>
            <input id="remove-product-name" data-remove-input name="name" type="text" autocomplete="off" required
                class="mt-1 w-full rounded border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
            <div class="mt-5 flex gap-3">
                <button type="submit" disabled class="rounded bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-500 disabled:cursor-not-allowed disabled:bg-slate-700 disabled:text-slate-400">Delete</button>
                <button type="button" data-remove-cancel class="px-4 py-2 text-sm text-slate-300 hover:text-white">Cancel</button>
            </div>
        </form>
    </dialog>
@endsection
