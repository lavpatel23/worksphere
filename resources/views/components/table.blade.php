<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
    <table {{ $attributes->merge(['class' => 'min-w-full divide-y divide-slate-200 text-left text-sm']) }}>
        @isset($head)
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                {{ $head }}
            </thead>
        @endisset
        <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
            {{ $slot }}
        </tbody>
    </table>
</div>
