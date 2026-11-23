@extends('layouts.app')

@php
    $editing = $account->exists;
    $self = $editing && $account->is(auth()->user());
@endphp

@section('content')
    <h1 class="text-xl font-semibold text-white">{{ $editing ? 'Editar utilizador' : 'Novo utilizador' }}</h1>
    <form method="POST" action="{{ $editing ? route('users.update', $account) : route('users.store') }}" class="mt-6 max-w-xl space-y-4">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif
        <div>
            <label for="name" class="block text-sm text-slate-300">Nome</label>
            <input id="name" name="name" value="{{ old('name', $account->name) }}" required
                class="mt-1 w-full rounded border border-slate-600 bg-slate-950 px-3 py-2 text-sm">
            @error('name')
                <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="email" class="block text-sm text-slate-300">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $account->email) }}" required
                class="mt-1 w-full rounded border border-slate-600 bg-slate-950 px-3 py-2 text-sm">
            @error('email')
                <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
            @enderror
        </div>
        @unless ($self)
            <div>
                <label for="password" class="block text-sm text-slate-300">{{ $editing ? 'Nova senha' : 'Senha' }}</label>
                <input id="password" name="password" type="password" @unless($editing) required @endunless
                    class="mt-1 w-full rounded border border-slate-600 bg-slate-950 px-3 py-2 text-sm">
                @if ($editing)
                    <p class="mt-1 text-xs text-slate-500">Deixe em branco para manter a senha atual.</p>
                @endif
                @error('password')
                    <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm text-slate-300">Confirmar senha</label>
                <input id="password_confirmation" name="password_confirmation" type="password" @unless($editing) required @endunless
                    class="mt-1 w-full rounded border border-slate-600 bg-slate-950 px-3 py-2 text-sm">
            </div>
        @else
            <p class="text-sm text-slate-400">
                Para mudar a sua senha, use <a href="{{ route('password.edit') }}" class="text-sky-400">Trocar senha</a>.
            </p>
        @endunless
        <div class="flex gap-3">
            <button type="submit" class="rounded bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-500">Guardar</button>
            <a href="{{ route('users.index') }}" class="px-4 py-2 text-sm text-slate-300 hover:text-white">Cancelar</a>
        </div>
    </form>
@endsection
