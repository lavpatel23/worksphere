@props([
    'type' => 'info',
    'dismissible' => true,
])

@php
    $styles = [
        'success' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
        'error' => 'bg-rose-50 border-rose-200 text-rose-800',
        'warning' => 'bg-amber-50 border-amber-200 text-amber-800',
        'info' => 'bg-indigo-50 border-indigo-200 text-indigo-800',
    ];
@endphp

<div
    x-data="{ open: true }"
    x-show="open"
    x-transition.opacity.duration.200ms
    role="alert"
    {{ $attributes->merge(['class' => 'flex items-start justify-between gap-3 rounded-lg border px-4 py-3 text-sm '.($styles[$type] ?? $styles['info'])]) }}
>
    <div class="flex-1">{{ $slot }}</div>

    @if ($dismissible)
        <button
            type="button"
            @click="open = false"
            class="shrink-0 rounded-md p-0.5 opacity-70 hover:opacity-100 focus:outline-none cursor-pointer"
            aria-label="Dismiss"
        >
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
            </svg>
        </button>
    @endif
</div>
