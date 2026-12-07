@extends('layouts.app')

@section('content')
    <div class="flex items-center justify-between gap-3">
        <h1 class="text-xl font-semibold text-white">Users</h1>
        <a href="{{ route('users.create') }}" class="rounded bg-sky-600 px-3 py-2 text-sm font-medium text-white hover:bg-sky-500">
            New user
        </a>
    </div>
    @if ($errors->has('user'))
        <p class="mt-4 text-sm text-red-400">{{ $errors->first('user') }}</p>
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
                            <a href="{{ route('users.password', $account) }}" title="Change password" aria-label="Change password" class="ml-1 inline-flex h-8 w-8 items-center justify-center rounded text-slate-300 hover:bg-slate-800 hover:text-white">
                                <x-icon name="key" />
                            </a>
                            @if (! $account->is(auth()->user()))
                                <form method="POST" action="{{ route('users.destroy', $account) }}" class="ml-1 inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Remove" aria-label="Remove" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded border-0 bg-transparent p-0 text-red-400 hover:bg-red-950 hover:text-red-300">
                                        <x-icon name="trash" />
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
