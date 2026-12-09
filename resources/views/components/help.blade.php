@props(['align' => 'start'])

<span class="field-help">
    <button type="button" class="inline-flex cursor-pointer text-slate-400 hover:text-white" aria-label="Help">
        <x-icon name="help" />
    </button>
    <span role="tooltip" @class(['field-help-bubble', 'is-end' => $align === 'end'])>{{ $slot }}</span>
</span>
