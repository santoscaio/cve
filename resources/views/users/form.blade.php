@extends('layouts.app')

@php
    $editing = $account->exists;
    $self = $editing && $account->is(auth()->user());
@endphp

@section('content')
    <h1 class="text-xl font-semibold text-white">{{ $editing ? 'Edit user' : 'New user' }}</h1>
    <form method="POST" action="{{ $editing ? route('users.update', $account) : route('users.store') }}" class="mt-6 max-w-xl space-y-4">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif
        <div>
            <label for="name" class="block text-sm text-slate-300">Name</label>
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
                <label for="password" class="block text-sm text-slate-300">{{ $editing ? 'New password' : 'Password' }}</label>
                <input id="password" name="password" type="password" @unless($editing) required @endunless
                    class="mt-1 w-full rounded border border-slate-600 bg-slate-950 px-3 py-2 text-sm">
                @if ($editing)
                    <p class="mt-1 text-xs text-slate-500">Leave blank to keep the current password.</p>
                @endif
                @error('password')
                    <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm text-slate-300">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" @unless($editing) required @endunless
                    class="mt-1 w-full rounded border border-slate-600 bg-slate-950 px-3 py-2 text-sm">
            </div>
        @else
            <p class="text-sm text-slate-400">
                To change your password, use <a href="{{ route('users.password', $account) }}" class="text-sky-400">Change password</a>.
            </p>
        @endunless
        <div>
            <input type="hidden" name="portuguese" value="0">
            <label class="flex items-center gap-2 text-sm text-slate-300">
                <input id="portuguese" type="checkbox" name="portuguese" value="1" @checked(filter_var(old('portuguese', $account->portuguese), FILTER_VALIDATE_BOOLEAN)) class="rounded border-slate-600">
                Portuguese
            </label>
            <p class="mt-1 text-xs text-slate-500">Show the Portuguese column beside the English alert text for this user.</p>
            @error('portuguese')
                <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
            @enderror
        </div>
        <div class="flex gap-3">
            <button type="submit" class="rounded bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-500">Save</button>
            <a href="{{ route('users.index') }}" class="px-4 py-2 text-sm text-slate-300 hover:text-white">Cancel</a>
        </div>
    </form>
@endsection
