@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'rows' => 4,
    'hint' => null,
    'required' => false,
])

@php
    $textareaId = $id ?? $name ?? 'textarea-'.\Illuminate\Support\Str::random(6);
    $hasError = $name !== null && $errors->has($name);
    $classes = 'block w-full rounded-lg border bg-white px-3.5 py-2 text-sm text-slate-900 shadow-xs transition placeholder:text-slate-400 focus:outline-none focus:ring-2 '
        .($hasError
            ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20'
            : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500/20');
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $textareaId }}" class="block text-sm font-medium text-slate-700">
            {{ $label }}
            @if ($required)
                <span class="text-rose-500">*</span>
            @endif
        </label>
    @endif

    <textarea
        id="{{ $textareaId }}"
        rows="{{ $rows }}"
        @if ($name) name="{{ $name }}" @endif
        @if ($required) required @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >{{ $slot }}</textarea>

    @if ($hint && ! $hasError)
        <p class="text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @if ($name)
        <x-input-error :messages="$errors->get($name)" />
    @endif
</div>
