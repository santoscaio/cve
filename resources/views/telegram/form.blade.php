@extends('layouts.app')

@php
    $chosen = collect(old('products', $selected))->map(fn ($id): int => (int) $id)->all();
@endphp

@section('content')
    <h1 class="text-xl font-semibold text-white">Telegram for {{ $user->name }}</h1>
    <p class="mt-1 text-sm text-slate-400">{{ $user->email }}</p>
    <form method="POST" action="{{ route('telegram.update', $user) }}" class="mt-6 max-w-xl space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label for="token" class="block text-sm text-slate-300">Bot token</label>
            <input id="token" name="token" type="password" autocomplete="new-password"
                class="mt-1 w-full rounded border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
            <p class="mt-1 text-xs text-slate-500">
                @if ($has_token)
                    A token is already stored. Leave this blank to keep it. The value is not shown again.
                @else
                    The token is encrypted and is not shown again.
                @endif
            </p>
            @error('token')
                <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="chat_id" class="block text-sm text-slate-300">Chat ID</label>
            <input id="chat_id" name="chat_id" value="{{ old('chat_id', $chat_id) }}" inputmode="numeric"
                class="mt-1 w-full rounded border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
            <p class="mt-1 text-xs text-slate-500">Leave the ID empty to stop sending for this user.</p>
            @error('chat_id')
                <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
            @enderror
        </div>
        <fieldset>
            <legend class="text-sm text-slate-300">Products in the report</legend>
            <div class="mt-2 space-y-2">
                @forelse ($products as $product)
                    <label class="flex items-center gap-2 text-sm text-slate-200">
                        <input type="checkbox" name="products[]" value="{{ $product->id }}" class="rounded border-slate-600" @checked(in_array($product->id, $chosen, true))>
                        {{ $product->name }}
                    </label>
                @empty
                    <p class="text-sm text-slate-400">There are no watched products yet.</p>
                @endforelse
            </div>
            @error('products')
                <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
            @enderror
        </fieldset>
        <div class="flex gap-3">
            <button type="submit" class="rounded bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-500">Save</button>
            <a href="{{ route('telegram.index') }}" class="px-4 py-2 text-sm text-slate-300 hover:text-white">Cancel</a>
        </div>
    </form>
    @if ($has_token)
        <div class="mt-6 flex flex-wrap gap-3">
            <form method="POST" action="{{ route('telegram.test', $user) }}">
                @csrf
                <button type="submit" class="rounded border border-slate-600 px-4 py-2 text-sm text-slate-200 hover:bg-slate-800">Send test</button>
            </form>
            <form method="POST" action="{{ route('telegram.report', $user) }}">
                @csrf
                <button type="submit" class="rounded border border-sky-700 px-4 py-2 text-sm text-sky-300 hover:bg-slate-800">Send summary</button>
            </form>
        </div>
        @if ($errors->has('telegram'))
            <p class="mt-3 text-sm text-red-400">{{ $errors->first('telegram') }}</p>
        @endif
    @endif
@endsection
