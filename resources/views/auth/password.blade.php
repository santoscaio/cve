@extends('layouts.app')

@section('content')
    <div class="max-w-md rounded-lg border border-slate-800 bg-slate-900 p-6">
        <h1 class="text-lg font-semibold text-white">Change password</h1>
        <p class="mt-1 text-sm text-slate-400">
            @if ($self)
                The current password is required before the new one is saved.
            @else
                Set a new password for {{ $account->name }}.
            @endif
        </p>
        <form method="POST" action="{{ route('users.password.update', $account) }}" class="mt-6 space-y-4">
            @csrf
            @method('PUT')
            @if ($self)
                <div>
                    <label for="current_password" class="block text-sm text-slate-300">Current password</label>
                    <div class="relative mt-1">
                        <input id="current_password" name="current_password" type="password" required
                            class="w-full rounded border border-slate-600 bg-slate-950 px-3 py-2 pr-10 text-sm">
                        <button type="button" data-password-toggle="current_password" title="Show password" aria-label="Show password" aria-pressed="false"
                            class="absolute inset-y-0 right-0 inline-flex w-10 cursor-pointer items-center justify-center rounded border-0 bg-transparent p-0 text-slate-400 hover:text-white">
                            <span data-password-icon="show"><x-icon name="eye" /></span>
                            <span data-password-icon="hide" class="hidden"><x-icon name="eye-off" /></span>
                        </button>
                    </div>
                    @error('current_password')
                        <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            @endif
            <div>
                <label for="password" class="block text-sm text-slate-300">New password</label>
                <div class="relative mt-1">
                    <input id="password" name="password" type="password" required
                        class="w-full rounded border border-slate-600 bg-slate-950 px-3 py-2 pr-10 text-sm">
                    <button type="button" data-password-toggle="password" title="Show password" aria-label="Show password" aria-pressed="false"
                        class="absolute inset-y-0 right-0 inline-flex w-10 cursor-pointer items-center justify-center rounded border-0 bg-transparent p-0 text-slate-400 hover:text-white">
                        <span data-password-icon="show"><x-icon name="eye" /></span>
                        <span data-password-icon="hide" class="hidden"><x-icon name="eye-off" /></span>
                    </button>
                </div>
                @error('password')
                    <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm text-slate-300">Confirm new password</label>
                <div class="relative mt-1">
                    <input id="password_confirmation" name="password_confirmation" type="password" required
                        class="w-full rounded border border-slate-600 bg-slate-950 px-3 py-2 pr-10 text-sm">
                    <button type="button" data-password-toggle="password_confirmation" title="Show password" aria-label="Show password" aria-pressed="false"
                        class="absolute inset-y-0 right-0 inline-flex w-10 cursor-pointer items-center justify-center rounded border-0 bg-transparent p-0 text-slate-400 hover:text-white">
                        <span data-password-icon="show"><x-icon name="eye" /></span>
                        <span data-password-icon="hide" class="hidden"><x-icon name="eye-off" /></span>
                    </button>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <button type="submit" class="rounded bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-500">
                    Save
                </button>
                <button type="button" data-password-clear class="cursor-pointer rounded border border-slate-600 bg-transparent px-4 py-2 text-sm text-slate-300 hover:bg-slate-800 hover:text-white">
                    Clear
                </button>
                <a href="{{ route('users.index') }}" class="px-2 py-2 text-sm text-slate-300 hover:text-white">Cancel</a>
            </div>
        </form>
    </div>
@endsection
