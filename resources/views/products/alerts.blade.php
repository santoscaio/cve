@extends('layouts.app')

@php
    $bands = [
        'critical' => 'Crítico 9.0–10',
        'high' => 'Alto 7.0–8.9',
        'medium' => 'Médio 4.0–6.9',
        'low' => 'Baixo 0.1–3.9',
        'none' => 'Nenhum 0',
        'unknown' => 'Sem CVSS',
    ];
@endphp

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-white">Alertas de {{ $product->name }}</h1>
            <p class="mt-1 text-sm text-slate-400">{{ $alerts->count() }} alerta(s), do mais recente para o mais antigo. Clique num CVE para abrir o detalhe em português e em inglês.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="text-sm text-sky-400 hover:text-sky-300">Voltar ao dashboard</a>
    </div>

    <div class="mt-4 flex flex-wrap gap-2 text-xs">
        @foreach ($bands as $key => $label)
            <span class="rounded border border-slate-700 px-2 py-1 text-slate-300">{{ $label }}: {{ $summary[$key] }}</span>
        @endforeach
        <span class="rounded border border-rose-700 px-2 py-1 text-rose-200">KEV: explorada em ambiente real</span>
    </div>

    <div class="mt-6 overflow-x-auto rounded-lg border border-slate-800">
        <table class="min-w-full text-left text-sm">
            <thead class="bg-slate-900 text-slate-400">
                <tr>
                    <th class="px-3 py-2 font-medium">Nível</th>
                    <th class="px-3 py-2 font-medium">Data</th>
                    <th class="px-3 py-2 font-medium">CVE</th>
                    <th class="px-3 py-2 font-medium">Nota</th>
                    <th class="px-3 py-2 font-medium">KEV</th>
                    <th class="px-3 py-2 font-medium">Termo</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($alerts as $alert)
                    @php $level = $levels[$alert->id]; @endphp
                    <tr class="border-t border-l-4 border-slate-800 {{ $level['row'] }}">
                        <td class="px-3 py-2">
                            <span class="inline-flex rounded px-2 py-1 text-xs font-semibold {{ $level['badge'] }}">{{ $level['label'] }}</span>
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap text-slate-300">{{ $alert->alert_on?->timezone('Europe/Lisbon')->toDateString() }}</td>
                        <td class="max-w-xl px-3 py-2">
                            <button
                                type="button"
                                class="text-left text-sky-400 hover:text-sky-300"
                                data-alert-detail="{{ route('products.alerts.show', [$product, $alert]) }}"
                            >
                                {{ $alert->cveEntry->cve_id }}
                            </button>
                            <p class="mt-1">
                                <button
                                    type="button"
                                    class="text-left text-slate-300 hover:text-white"
                                    data-alert-detail="{{ route('products.alerts.show', [$product, $alert]) }}"
                                >
                                    {{ $alert->cveEntry->title }}
                                </button>
                            </p>
                        </td>
                        <td class="px-3 py-2 font-medium text-white">{{ $alert->cveEntry->cvss ?? 'Sem nota' }}</td>
                        <td class="px-3 py-2">
                            @if ($alert->cveEntry->kev)
                                <span class="inline-flex rounded bg-rose-600 px-2 py-1 text-xs font-semibold text-white">KEV</span>
                            @else
                                <span class="text-slate-400">Não</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-slate-300">{{ $alert->matched_term }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-3 py-6 text-slate-400">Este produto ainda não tem alertas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <dialog id="alert-dialog" class="fixed inset-0 m-auto h-fit max-h-[calc(100dvh-2rem)] w-[min(64rem,calc(100%-2rem))] overflow-hidden rounded-lg border border-slate-700 bg-slate-900 p-0 text-slate-100 shadow-2xl backdrop:bg-slate-950/80">
        <div class="flex items-start justify-between gap-3 border-b border-slate-800 px-4 py-3">
            <div>
                <h2 id="alert-dialog-title" class="text-lg font-semibold text-white"></h2>
                <p id="alert-dialog-meta" class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-400"></p>
            </div>
            <button type="button" class="rounded border border-slate-700 px-3 py-1 text-sm text-slate-200 hover:bg-slate-800" data-alert-close>Fechar</button>
        </div>
        <div class="max-h-[calc(100dvh-7rem)] overflow-y-auto px-4 py-4">
            <p id="alert-dialog-status" class="text-sm text-slate-300">A carregar o detalhe.</p>
            <p id="alert-dialog-pending" class="mt-3 hidden text-sm text-amber-200">O texto completo ainda está a ser importado do cve.now. Por agora aparece o título.</p>
            <p id="alert-dialog-note" class="mt-3 hidden text-sm text-slate-400">O texto em português é uma tradução do conteúdo em inglês publicado no cve.now.</p>
            <a id="alert-dialog-link" class="mt-3 hidden inline-flex text-sm text-sky-400 hover:text-sky-300" href="#" target="_blank" rel="noopener noreferrer">Abrir no cve.now</a>
            <div id="alert-dialog-sections" class="mt-2 hidden">
                @foreach ([
                    'title' => ['Título', 'Title'],
                    'summary' => ['Resumo', 'Summary'],
                    'description' => ['Descrição original', 'Original description'],
                    'impact' => ['Impacto', 'Impact'],
                    'fix' => ['Correção', 'Fix'],
                    'conditions' => ['Condições', 'Conditions'],
                ] as $key => [$portuguese, $english])
                    <section data-section="{{ $key }}" class="mt-4 hidden grid gap-3 border-t border-slate-800 pt-4 md:grid-cols-2">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Português · {{ $portuguese }}</p>
                            <p data-lang="pt" class="mt-2 whitespace-pre-wrap text-sm leading-6 text-slate-100"></p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">English · {{ $english }}</p>
                            <p data-lang="en" class="mt-2 whitespace-pre-wrap text-sm leading-6 text-slate-300"></p>
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    </dialog>
@endsection
