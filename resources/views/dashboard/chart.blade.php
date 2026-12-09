@php
    $values = array_values($row['counts']);
    $labels = array_values($days);
    $peak = max($values === [] ? [0] : $values);
    $scale = $peak > 0 ? $peak : 1;
    $width = 320;
    $height = 96;
    $gap = 2;
    $count = max(count($values), 1);
    $barWidth = ($width - (($count - 1) * $gap)) / $count;
    $tickIndexes = array_values(array_unique([0, 7, 14, 21, count($labels) - 1]));
    $startLabel = $labels === [] ? '' : \Illuminate\Support\Carbon::parse($labels[0])->format('d/m');
    $endLabel = $labels === [] ? '' : \Illuminate\Support\Carbon::parse($labels[array_key_last($labels)])->format('d/m');
@endphp
<article class="rounded-lg border border-slate-800 bg-slate-900 p-4">
    <div class="flex items-start justify-between gap-3">
        <div>
            <a href="{{ route('products.alerts', $row['product']) }}" class="font-medium text-sky-400 hover:text-sky-300">
                {{ $row['product']->name }}
            </a>
            <p class="mt-1 text-xs text-slate-500">{{ $startLabel }} to today, {{ $endLabel }}</p>
        </div>
        <p class="text-right">
            <span class="block text-lg font-semibold text-white">{{ $row['total'] }}</span>
            <span class="text-xs text-slate-500">{{ $row['total'] === 1 ? 'alert' : 'alerts' }}</span>
        </p>
    </div>
    <svg viewBox="0 0 {{ $width }} {{ $height }}" preserveAspectRatio="none" class="dashboard-chart mt-4 block w-full" role="img" aria-label="Alerts for {{ $row['product']->name }} over the last 30 days">
        @foreach ($values as $index => $value)
            @php
                $barHeight = $value === 0 ? 1 : max(3, ($value / $scale) * ($height - 4));
                $x = $index * ($barWidth + $gap);
                $y = $height - $barHeight;
            @endphp
            <rect
                x="{{ $x }}"
                y="{{ $y }}"
                width="{{ $barWidth }}"
                height="{{ $barHeight }}"
                rx="1"
                fill="{{ $value === 0 ? '#334155' : '#38bdf8' }}"
            >
                <title>{{ $labels[$index] }}: {{ $value }}</title>
            </rect>
        @endforeach
    </svg>
    <div class="relative mt-1 h-4 text-[10px] leading-4 text-slate-500">
        @foreach ($tickIndexes as $index)
            @if (isset($labels[$index]))
                @php
                    $center = (($index * ($barWidth + $gap)) + ($barWidth / 2)) / $width * 100;
                    $isToday = $index === count($labels) - 1;
                @endphp
                <span class="absolute -translate-x-1/2 whitespace-nowrap {{ $isToday ? 'font-medium text-slate-200' : '' }}" style="left: {{ $center }}%">{{ \Illuminate\Support\Carbon::parse($labels[$index])->format('d/m') }}</span>
            @endif
        @endforeach
    </div>
</article>
