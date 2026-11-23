@extends('layouts.app')

@php
    $editing = $product->exists;
    $terms = old('terms', implode("\n", $product->terms ?? []));
@endphp

@section('content')
    <h1 class="text-xl font-semibold text-white">{{ $editing ? 'Editar produto' : 'Novo produto' }}</h1>
    <form method="POST" action="{{ $editing ? route('products.update', $product) : route('products.store') }}" class="mt-6 max-w-xl space-y-4">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif
        <div>
            <label for="name" class="block text-sm text-slate-300">Nome</label>
            <input id="name" name="name" value="{{ old('name', $product->name) }}" required
                class="mt-1 w-full rounded border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
            @error('name')
                <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="terms" class="block text-sm text-slate-300">Termos de correspondência</label>
            <textarea id="terms" name="terms" rows="5" required
                class="mt-1 w-full rounded border border-slate-700 bg-slate-950 px-3 py-2 text-sm">{{ $terms }}</textarea>
            <p class="mt-1 text-xs text-slate-500">Um termo por linha. Termos curtos respeitam limite de palavra.</p>
            @error('terms')
                <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="tech" class="block text-sm text-slate-300">Tech do cve.now</label>
            <input id="tech" name="tech" value="{{ old('tech', $product->tech) }}"
                class="mt-1 w-full rounded border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
            @error('tech')
                <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
            @enderror
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-300">
            <input type="checkbox" name="active" value="1" @checked(old('active', $product->active)) class="rounded border-slate-600">
            Ativo
        </label>
        <div class="flex gap-3">
            <button type="submit" class="rounded bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-500">Guardar</button>
            <a href="{{ route('products.index') }}" class="px-4 py-2 text-sm text-slate-300 hover:text-white">Cancelar</a>
        </div>
    </form>
@endsection
