@props(['paginator' => null])

@if ($paginator && $paginator->hasPages())
    <div {{ $attributes->merge(['class' => 'mt-4 border-t border-slate-100 pt-4']) }}>
        {{ $paginator->links() }}
    </div>
@endif
