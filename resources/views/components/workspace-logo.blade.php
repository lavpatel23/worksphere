@props([
    'workspace',
    'size' => 'md',
])

@php
    $sizes = [
        'sm' => 'h-8 w-8 text-xs rounded-lg',
        'md' => 'h-10 w-10 text-sm rounded-xl',
        'lg' => 'h-14 w-14 text-lg rounded-xl',
    ];
    $sizeClass = $sizes[$size] ?? $sizes['md'];
@endphp

@if ($workspace->logo_url)
    <img
        src="{{ $workspace->logo_url }}"
        alt="{{ $workspace->name }}"
        {{ $attributes->merge(['class' => $sizeClass.' object-cover ring-1 ring-slate-200 bg-white shrink-0']) }}
    >
@else
    <div {{ $attributes->merge(['class' => $sizeClass.' inline-flex items-center justify-center bg-gradient-to-br from-indigo-600 to-violet-600 font-bold text-white shadow-xs shrink-0']) }}>
        {{ $workspace->initials() }}
    </div>
@endif
