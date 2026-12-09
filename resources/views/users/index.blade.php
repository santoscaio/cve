@extends('layouts.app')

@section('content')
    <div class="flex items-center justify-between gap-3">
        <h1 class="text-xl font-semibold text-white">Users</h1>
        <a href="{{ route('users.create') }}" class="rounded bg-sky-600 px-3 py-2 text-sm font-medium text-white hover:bg-sky-500">
            New user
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
                    <th class="px-3 py-2 font-medium">Email</th>
                    <th class="px-3 py-2 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $account)
                    <tr class="border-t border-slate-800">
                        <td class="px-3 py-2 text-white">{{ $account->name }}</td>
                        <td class="px-3 py-2 text-slate-300">{{ $account->email }}</td>
                        <td class="px-3 py-2 text-right whitespace-nowrap">
                            <a href="{{ route('users.edit', $account) }}" title="Edit" aria-label="Edit" class="inline-flex h-8 w-8 items-center justify-center rounded text-slate-300 hover:bg-slate-800 hover:text-white">
                                <x-icon name="edit" />
                            </a>
                            <a href="{{ route('telegram.edit', $account) }}" title="Telegram" aria-label="Telegram" class="ml-1 inline-flex h-8 w-8 items-center justify-center rounded text-sky-400 hover:bg-slate-800 hover:text-sky-300">
                                <x-icon name="send" />
                            </a>
                            @if ($account->is(auth()->user()))
                                <span title="Locked" aria-label="Locked" class="ml-1 inline-flex h-8 w-8 cursor-not-allowed items-center justify-center rounded text-slate-500">
                                    <x-icon name="lock" />
                                </span>
                            @else
                                <button type="button" title="Remove" aria-label="Remove"
                                    data-remove-user
                                    data-remove-action="{{ route('users.destroy', $account) }}"
                                    data-remove-email="{{ $account->email }}"
                                    data-remove-name="{{ $account->name }}"
                                    class="ml-1 inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded border-0 bg-transparent p-0 text-red-400 hover:bg-red-950 hover:text-red-300">
                                    <x-icon name="trash" />
                                </button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <dialog id="remove-user-dialog" class="fixed inset-0 m-auto h-fit w-[min(28rem,calc(100%-2rem))] rounded-lg border border-slate-700 bg-slate-900 p-0 text-slate-100 shadow-2xl backdrop:bg-slate-950/80">
        <form method="POST" id="remove-user-form" action="{{ route('users.index') }}" class="p-5">
            @csrf
            @method('DELETE')
            <h2 class="text-lg font-semibold text-white">Remove user</h2>
            <p id="remove-user-prompt" data-remove-prompt class="mt-2 text-sm text-slate-300">Are you sure? Type the email to confirm.</p>
            <label for="remove-user-email" class="mt-4 block text-sm text-slate-300">Email</label>
            <input id="remove-user-email" data-remove-input name="email" type="email" autocomplete="off" required
                class="mt-1 w-full rounded border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
            <div class="mt-5 flex gap-3">
                <button type="submit" id="remove-user-confirm" disabled class="rounded bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-500 disabled:cursor-not-allowed disabled:bg-slate-700 disabled:text-slate-400">Remove</button>
                <button type="button" data-remove-cancel class="px-4 py-2 text-sm text-slate-300 hover:text-white">Cancel</button>
            </div>
        </form>
    </dialog>
@endsection
