@extends('layouts.app')

@php
    $editing = $product->exists;
    $terms = old('terms', implode("\n", $product->terms ?? []));
    $excludes = old('excludes', implode("\n", $product->excludes ?? []));
@endphp

@section('content')
    <h1 class="text-xl font-semibold text-white">{{ $editing ? 'Edit product' : 'New product' }}</h1>
    <form method="POST" action="{{ $editing ? route('products.update', $product) : route('products.store') }}" class="product-form mt-6 space-y-4">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif
        <div>
            <label for="name" class="block text-sm text-slate-300">Name</label>
            <input id="name" name="name" value="{{ old('name', $product->name) }}" required
                class="mt-1 w-full rounded border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
            @error('name')
                <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
            @enderror
        </div>
        <div class="product-pair grid gap-4">
            <div>
                <div class="flex items-center gap-1">
                    <label for="terms" class="text-sm text-slate-300">Match terms</label>
                    <x-help>One term per line. Short terms match a whole word.</x-help>
                </div>
                <textarea id="terms" name="terms" rows="5" required
                    class="mt-1 w-full rounded border border-slate-700 bg-slate-950 px-3 py-2 text-sm">{{ $terms }}</textarea>
                @error('terms')
                    <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <div class="flex items-center gap-1">
                    <label for="excludes" class="text-sm text-slate-300">Exclusions</label>
                    <x-help>One word or phrase per line. An alert is dropped when the text contains it. For PHP, for example, wordpress.</x-help>
                </div>
                <textarea id="excludes" name="excludes" rows="5"
                    class="mt-1 w-full rounded border border-slate-700 bg-slate-950 px-3 py-2 text-sm">{{ $excludes }}</textarea>
                @error('excludes')
                    <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                @enderror
            </div>
        </div>
        <div class="product-status grid gap-4">
            <div>
                <label for="tech" class="block text-sm text-slate-300">cve.now tech</label>
                <input id="tech" name="tech" value="{{ old('tech', $product->tech) }}"
                    class="mt-1 w-full rounded border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                @error('tech')
                    <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <p class="text-sm text-slate-300">State</p>
                <label class="mt-1 flex h-10 items-center gap-2 text-sm text-slate-300">
                    <input type="checkbox" name="active" value="1" @checked(old('active', $product->active)) class="rounded border-slate-600">
                    Active
                </label>
            </div>
        </div>
        <div class="flex gap-3">
            <button type="submit" class="rounded bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-500">Save</button>
            <a href="{{ route('products.index') }}" class="px-4 py-2 text-sm text-slate-300 hover:text-white">Cancel</a>
        </div>
    </form>
@endsection
