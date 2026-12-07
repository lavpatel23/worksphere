@props(['active' => false])

<a {{ $attributes->merge(['class' => 'flex items-center gap-2.5 w-full px-4 py-2 text-left text-sm transition-colors '.($active ? 'bg-indigo-50 text-indigo-700 font-medium' : 'text-slate-700 hover:bg-slate-50')]) }}>
    {{ $slot }}
</a>
