@extends('layouts.app')

@php
    $chosen = collect(old('products', $selected))->map(fn ($id): int => (int) $id)->all();
    $productColumns = max(1, min(4, intdiv($products->count(), 3)));
    $productGrid = match ($productColumns) {
        4 => 'grid-cols-1 sm:grid-cols-2 xl:grid-cols-4',
        3 => 'grid-cols-1 sm:grid-cols-2 xl:grid-cols-3',
        2 => 'grid-cols-1 sm:grid-cols-2',
        default => 'grid-cols-1',
    };
@endphp

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-semibold text-white">Telegram for {{ $user->name }}</h1>
        @if ($has_token)
            <div class="flex flex-wrap gap-3">
                <form method="POST" action="{{ route('telegram.test', $user) }}">
                    @csrf
                    <button type="submit" class="rounded border border-slate-600 px-4 py-2 text-sm text-slate-200 hover:bg-slate-800">Send test</button>
                </form>
                <form method="POST" action="{{ route('telegram.report', $user) }}">
                    @csrf
                    <button type="submit" class="rounded border border-sky-700 px-4 py-2 text-sm text-sky-300 hover:bg-slate-800">Send summary</button>
                </form>
            </div>
        @endif
    </div>
    <p class="mt-1 text-sm text-slate-400">{{ $user->email }}</p>
    @if ($errors->has('telegram'))
        <p class="mt-3 text-sm text-red-400">{{ $errors->first('telegram') }}</p>
    @endif
    <form method="POST" action="{{ route('telegram.update', $user) }}" class="mt-6 space-y-4">
        @csrf
        @method('PUT')
        <div>
            <div class="flex items-center gap-1">
                <label for="token" class="text-sm text-slate-300">Bot token</label>
                <x-help>
                    @if ($has_token)
                        A token is already stored. Leave this blank to keep it. The value is not shown again.
                    @else
                        The token is encrypted and is not shown again.
                    @endif
                </x-help>
            </div>
            <input id="token" name="token" type="password" autocomplete="new-password"
                class="mt-1 w-full rounded border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
            @error('token')
                <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
            @enderror
        </div>
        <div class="flex items-start gap-4">
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-1">
                    <label for="chat_id" class="text-sm text-slate-300">Chat ID</label>
                    <x-help>Leave the ID empty to stop sending for this user.</x-help>
                </div>
                <input id="chat_id" name="chat_id" value="{{ old('chat_id', $chat_id) }}" inputmode="numeric"
                    class="mt-1 w-full rounded border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                @error('chat_id')
                    <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                @enderror
            </div>
            <div class="w-32 shrink-0">
                <div class="flex items-center gap-1">
                    <label for="report_time" class="text-sm text-slate-300">Report hour</label>
                    <x-help align="end">Sent once a day at this hour, on the hour.</x-help>
                </div>
                <select id="report_time" name="report_time" class="mt-1 w-full rounded border border-slate-700 bg-slate-950 px-2 py-2 text-sm">
                    @for ($option = 0; $option < 24; $option++)
                        <option value="{{ $option }}" @selected((int) old('report_time', $report_hour) === $option)>{{ sprintf('%02d:00', $option) }}</option>
                    @endfor
                </select>
                @error('report_time')
                    <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                @enderror
            </div>
        </div>
        <fieldset>
            <legend class="text-sm text-slate-300">Products in the report</legend>
            <div class="mt-2 grid gap-x-6 gap-y-2 {{ $productGrid }}" data-columns="{{ $productColumns }}">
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
            <a href="{{ route('users.index') }}" class="px-4 py-2 text-sm text-slate-300 hover:text-white">Cancel</a>
        </div>
    </form>
@endsection
