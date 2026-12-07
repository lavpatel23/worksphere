<x-app-layout>
    <x-slot:title>Manage Plans — Platform Admin</x-slot:title>
    <x-slot:header>Platform Admin &middot; Subscription Plans</x-slot:header>

    <div class="space-y-6">
        <x-button href="{{ route('admin.dashboard') }}" variant="ghost" size="sm">&larr; Admin Dashboard</x-button>

        <div class="grid gap-6 lg:grid-cols-3">
            @foreach ($plans as $plan)
                <x-card title="{{ $plan->name }} ({{ $plan->slug }})" description="{{ $plan->description }}">
                    <form method="POST" action="{{ route('admin.plans.update', $plan) }}" class="space-y-4">
                        @csrf
                        @method('PATCH')

                        <x-input label="Monthly price (cents)" name="monthly_price_cents" type="number" :value="$plan->monthly_price_cents" required />
                        <x-input label="Annual price (cents)" name="annual_price_cents" type="number" :value="$plan->annual_price_cents" required />
                        <x-input label="Max projects (blank = unlimited)" name="max_projects" type="number" :value="$plan->limit('max_projects')" />
                        <x-input label="Max members (blank = unlimited)" name="max_members" type="number" :value="$plan->limit('max_members')" />
                        <x-input label="Max storage MB (blank = unlimited)" name="max_storage_mb" type="number" :value="$plan->limit('max_storage_mb')" />

                        <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" @checked($plan->is_active) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                            <span>Plan active for new subscriptions</span>
                        </label>

                        <x-button type="submit" class="w-full" size="sm">Save {{ $plan->name }} Limits</x-button>
                    </form>
                </x-card>
            @endforeach
        </div>
    </div>
</x-app-layout>
