@props([
    'user',
    'size' => 'md',
])

@php
    $sizes = [
        'sm' => 'h-8 w-8 text-xs',
        'md' => 'h-9 w-9 text-sm',
        'lg' => 'h-16 w-16 text-xl',
    ];
@endphp

@if ($user->avatar_url)
    <img
        src="{{ $user->avatar_url }}"
        alt="{{ $user->name }}"
        {{ $attributes->merge(['class' => ($sizes[$size] ?? $sizes['md']).' rounded-full object-cover ring-2 ring-white shadow-xs']) }}
    >
@else
    <div {{ $attributes->merge(['class' => ($sizes[$size] ?? $sizes['md']).' inline-flex items-center justify-center rounded-full bg-indigo-100 font-semibold text-indigo-700 ring-2 ring-white']) }}>
        {{ $user->initials() }}
    </div>
@endif
