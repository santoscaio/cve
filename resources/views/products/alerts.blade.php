@extends('layouts.app')

@php
    $bands = [
        'critical' => 'Critical 9.0–10',
        'high' => 'High 7.0–8.9',
        'medium' => 'Medium 4.0–6.9',
        'low' => 'Low 0.1–3.9',
    ];
    $portugueseEnabled = (bool) auth()->user()?->portuguese;
    $alertFilterUrl = function (?string $nextLevel, bool $nextKev) use ($product): string {
        $query = array_filter([
            'level' => $nextLevel,
            'kev' => $nextKev ? '1' : null,
        ]);

        return route('products.alerts', ['product' => $product, ...$query]);
    };
    $sections = [
        'title' => 'Title',
        'summary' => 'Summary',
        'description' => 'Original description',
        'impact' => 'Impact',
        'fix' => 'Fix',
        'conditions' => 'Conditions',
    ];
@endphp

@section('content')
    <div>
        <h1 class="text-xl font-semibold text-white">Alerts for {{ $product->name }}</h1>
        <p id="alert-list-summary" data-alert-total="{{ $alerts->total() }}" class="mt-1 text-sm text-slate-400">{{ $alerts->total() }} alert(s), newest first. Click a box to filter and a CVE to open the detail.</p>
    </div>

    <div class="mt-4 flex flex-wrap gap-2 text-xs">
        @foreach ($bands as $key => $label)
            <a
                href="{{ $alertFilterUrl($level === $key ? null : $key, $kev) }}"
                data-alert-filter="{{ $key }}"
                aria-pressed="{{ $level === $key ? 'true' : 'false' }}"
                class="cursor-pointer rounded border border-slate-700 px-2 py-1 text-slate-300 hover:border-slate-500 aria-pressed:border-sky-400 aria-pressed:bg-slate-800 aria-pressed:text-white"
            >{{ $label }}: {{ $summary[$key] }}</a>
        @endforeach
        <a
            href="{{ $alertFilterUrl($level, ! $kev) }}"
            data-alert-filter="kev"
            aria-pressed="{{ $kev ? 'true' : 'false' }}"
            class="cursor-pointer rounded border border-rose-700 px-2 py-1 text-rose-200 hover:border-rose-500 aria-pressed:border-rose-400 aria-pressed:bg-rose-950 aria-pressed:text-white"
        >KEV: exploited in the wild</a>
    </div>

    <div class="mt-6 overflow-x-auto rounded-lg border border-slate-800">
        <table class="min-w-full text-left text-sm">
            <thead class="bg-slate-900 text-slate-400">
                <tr>
                    <th class="px-3 py-2 font-medium">Level</th>
                    <th class="px-3 py-2 font-medium">Date</th>
                    <th class="px-3 py-2 font-medium">CVE</th>
                    <th class="px-3 py-2 font-medium">Score</th>
                    <th class="px-3 py-2 font-medium">KEV</th>
                    <th class="px-3 py-2 font-medium">Term</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($alerts as $alert)
                    @php $level = $levels[$alert->id]; @endphp
                    <tr data-alert-row data-level="{{ $level['key'] }}" data-kev="{{ $alert->cveEntry->kev ? '1' : '0' }}" class="border-t border-l-4 border-slate-800 {{ $level['row'] }}">
                        <td class="px-3 py-2">
                            <span class="inline-flex rounded px-2 py-1 text-xs font-semibold {{ $level['badge'] }}">{{ $level['label'] }}</span>
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap text-slate-300">{{ $alert->alert_on?->timezone(config('app.timezone'))->toDateString() }}</td>
                        <td class="max-w-xl px-3 py-2">
                            <button
                                type="button"
                                class="cursor-pointer text-left text-sky-400 hover:text-sky-300"
                                data-alert-detail="{{ route('products.alerts.show', [$product, $alert]) }}"
                            >
                                {{ $alert->cveEntry->cve_id }}
                            </button>
                            <p class="mt-1">
                                <button
                                    type="button"
                                    class="cursor-pointer text-left text-slate-300 hover:text-white"
                                    data-alert-detail="{{ route('products.alerts.show', [$product, $alert]) }}"
                                >
                                    {{ $alert->cveEntry->title }}
                                </button>
                            </p>
                        </td>
                        <td class="px-3 py-2 font-medium text-white">{{ $alert->cveEntry->cvss ?? 'No score' }}</td>
                        <td class="px-3 py-2">
                            @if ($alert->cveEntry->kev)
                                <span class="inline-flex rounded bg-rose-600 px-2 py-1 text-xs font-semibold text-white">KEV</span>
                            @else
                                <span class="text-slate-400">No</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-slate-300">{{ $alert->matched_term }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-3 py-6 text-slate-400">{{ $level || $kev ? 'No alerts match this filter.' : 'This product has no alerts yet.' }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($alerts->hasPages())
        <nav class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm" aria-label="Pagination">
            <p class="text-slate-400">{{ $alerts->firstItem() }}–{{ $alerts->lastItem() }} of {{ $alerts->total() }}</p>
            <div class="flex flex-wrap gap-1">
                @foreach ($alerts->onEachSide(1)->linkCollection() as $link)
                    @php($label = html_entity_decode(strip_tags($link['label'])))
                    @if ($link['url'])
                        <a href="{{ $link['url'] }}" @class([
                            'rounded px-3 py-1',
                            'bg-sky-600 text-white' => $link['active'],
                            'text-slate-300 hover:bg-slate-800' => ! $link['active'],
                        ])>{{ $label }}</a>
                    @else
                        <span class="rounded px-3 py-1 text-slate-600">{{ $label }}</span>
                    @endif
                @endforeach
            </div>
        </nav>
    @endif

    <dialog id="alert-dialog" class="fixed inset-0 m-auto h-fit max-h-[calc(100dvh-2rem)] w-[min(64rem,calc(100%-2rem))] overflow-hidden rounded-lg border border-slate-700 bg-slate-900 p-0 text-slate-100 shadow-2xl backdrop:bg-slate-950/80">
        <div class="px-4 py-3">
            <div class="flex items-center justify-between gap-3">
                <h2 id="alert-dialog-title" class="flex min-w-0 items-center gap-2 text-lg font-semibold text-white"></h2>
                <div class="flex shrink-0 items-center gap-3">
                    <a id="alert-dialog-link" class="hidden text-sm text-sky-400 hover:text-sky-300" href="#" target="_blank" rel="noopener noreferrer">Open on cve.now</a>
                    <button type="button" title="Close" aria-label="Close" data-alert-close class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded text-slate-300 hover:bg-slate-800 hover:text-white">
                        <x-icon name="x" />
                    </button>
                </div>
            </div>
            <p id="alert-dialog-meta" class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-400"></p>
        </div>
        <div class="max-h-[calc(100dvh-7rem)] overflow-y-auto px-4 py-4">
            <p id="alert-dialog-status" class="text-sm text-slate-300">Loading the detail.</p>
            <p id="alert-dialog-pending" class="mt-3 hidden text-sm text-amber-200">The full text is still being imported from cve.now. Only the title is available for now.</p>
            <div id="alert-dialog-sections" class="mt-2 hidden">
                @foreach ($sections as $key => $label)
                    <section data-section="{{ $key }}" class="mt-4 hidden grid gap-3 border-t border-slate-800 pt-4 first:mt-0 first:border-t-0 first:pt-0 {{ $portugueseEnabled ? 'md:grid-cols-2' : '' }}">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">English · {{ $label }}</p>
                            <p data-lang="en" class="mt-2 whitespace-pre-wrap text-sm leading-6 text-slate-100"></p>
                        </div>
                        @if ($portugueseEnabled)
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Portuguese · {{ $label }}</p>
                                <p data-lang="pt" class="mt-2 whitespace-pre-wrap text-sm leading-6 text-slate-300"></p>
                            </div>
                        @endif
                    </section>
                @endforeach
            </div>
        </div>
    </dialog>
@endsection
