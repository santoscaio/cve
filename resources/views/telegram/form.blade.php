@extends('layouts.app')

@php
    $chosen = collect(old('products', $selected))->map(fn ($id): int => (int) $id)->all();
@endphp

@section('content')
    <h1 class="text-xl font-semibold text-white">Telegram de {{ $user->name }}</h1>
    <p class="mt-1 text-sm text-slate-400">{{ $user->email }}</p>
    <form method="POST" action="{{ route('telegram.update', $user) }}" class="mt-6 max-w-xl space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label for="token" class="block text-sm text-slate-300">Token do robô</label>
            <input id="token" name="token" type="password" autocomplete="new-password"
                class="mt-1 w-full rounded border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
            <p class="mt-1 text-xs text-slate-500">
                @if ($has_token)
                    Já existe um token guardado. Deixe em branco para o manter. O valor não volta a ser mostrado.
                @else
                    O token fica cifrado e não volta a ser mostrado.
                @endif
            </p>
            @error('token')
                <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="chat_id" class="block text-sm text-slate-300">ID do chat</label>
            <input id="chat_id" name="chat_id" value="{{ old('chat_id', $chat_id) }}" inputmode="numeric"
                class="mt-1 w-full rounded border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
            <p class="mt-1 text-xs text-slate-500">Deixe o ID vazio para desativar o envio deste utilizador.</p>
            @error('chat_id')
                <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
            @enderror
        </div>
        <fieldset>
            <legend class="text-sm text-slate-300">Produtos no relatório</legend>
            <div class="mt-2 space-y-2">
                @forelse ($products as $product)
                    <label class="flex items-center gap-2 text-sm text-slate-200">
                        <input type="checkbox" name="products[]" value="{{ $product->id }}" class="rounded border-slate-600" @checked(in_array($product->id, $chosen, true))>
                        {{ $product->name }}
                    </label>
                @empty
                    <p class="text-sm text-slate-400">Ainda não há produtos vigiados.</p>
                @endforelse
            </div>
            @error('products')
                <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
            @enderror
        </fieldset>
        <div class="flex gap-3">
            <button type="submit" class="rounded bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-500">Guardar</button>
            <a href="{{ route('telegram.index') }}" class="px-4 py-2 text-sm text-slate-300 hover:text-white">Cancelar</a>
        </div>
    </form>
    @if ($has_token)
        <div class="mt-6 flex flex-wrap gap-3">
            <form method="POST" action="{{ route('telegram.test', $user) }}">
                @csrf
                <button type="submit" class="rounded border border-slate-600 px-4 py-2 text-sm text-slate-200 hover:bg-slate-800">Enviar teste</button>
            </form>
            <form method="POST" action="{{ route('telegram.report', $user) }}">
                @csrf
                <button type="submit" class="rounded border border-sky-700 px-4 py-2 text-sm text-sky-300 hover:bg-slate-800">Enviar resumo</button>
            </form>
        </div>
        @if ($errors->has('telegram'))
            <p class="mt-3 text-sm text-red-400">{{ $errors->first('telegram') }}</p>
        @endif
    @endif
@endsection
