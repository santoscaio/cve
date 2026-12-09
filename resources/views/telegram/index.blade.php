@extends('layouts.app')

@section('content')
    <div>
        <h1 class="text-xl font-semibold text-white">Telegram</h1>
        <p class="mt-1 max-w-3xl text-sm text-slate-400">Each user chooses a full hour. The report goes out once a day at that hour, in the application timezone, with yesterday's and today's alerts.</p>
    </div>
    @if ($errors->has('telegram'))
        <p class="mt-4 text-sm text-red-400">{{ $errors->first('telegram') }}</p>
    @endif
    <div class="mt-6 overflow-x-auto rounded-lg border border-slate-800">
        <table class="min-w-full text-left text-sm">
            <thead class="bg-slate-900 text-slate-400">
                <tr>
                    <th class="px-3 py-2 font-medium">User</th>
                    <th class="px-3 py-2 font-medium">Chat</th>
                    <th class="px-3 py-2 font-medium">Hour</th>
                    <th class="px-3 py-2 font-medium">Products</th>
                    <th class="px-3 py-2 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $account)
                    @php $channel = $account->telegramSubscription; @endphp
                    <tr class="border-t border-slate-800">
                        <td class="px-3 py-2">
                            <span class="block text-white">{{ $account->name }}</span>
                            <span class="text-slate-400">{{ $account->email }}</span>
                        </td>
                        <td class="px-3 py-2 text-slate-300">{{ $channel?->chat_id ?? 'Not configured' }}</td>
                        <td class="px-3 py-2 text-slate-300">{{ $channel ? sprintf('%02d:00', $channel->reportHour()) : '' }}</td>
                        <td class="px-3 py-2 text-slate-300">
                            {{ $channel ? $channel->products->sortBy('name')->pluck('name')->join(', ') : '' }}
                        </td>
                        <td class="px-3 py-2 text-right whitespace-nowrap">
                            @if ($channel)
                                <form method="POST" action="{{ route('telegram.test', $account) }}" class="inline">
                                    @csrf
                                    <button type="submit" title="Send test" aria-label="Send test" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded border-0 bg-transparent p-0 text-slate-300 hover:bg-slate-800 hover:text-white">
                                        <x-icon name="send" />
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('telegram.report', $account) }}" class="ml-1 inline">
                                    @csrf
                                    <button type="submit" title="Send summary" aria-label="Send summary" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded border-0 bg-transparent p-0 text-sky-400 hover:bg-slate-800 hover:text-sky-300">
                                        <x-icon name="document" />
                                    </button>
                                </form>
                            @endif
                            <a href="{{ route('telegram.edit', $account) }}" title="Configure" aria-label="Configure" class="ml-1 inline-flex h-8 w-8 items-center justify-center rounded text-slate-300 hover:bg-slate-800 hover:text-white">
                                <x-icon name="cog" />
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
