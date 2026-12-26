<x-layouts.app title="My websites">
    <x-ui.page-header title="My websites">
        <x-slot name="actions">
            <x-form.secondary-button href="{{ route('websites.create') }}">Add website</x-form.secondary-button>
        </x-slot>
    </x-ui.page-header>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($sites as $site)
            <x-ui.card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold">{{ $site->name }}</h2>
                        @if ($site->publicUrl())
                            <p class="mt-1 text-sm text-gray-500">{{ preg_replace('#^https?://#', '', $site->publicUrl()) }}</p>
                        @else
                            <p class="mt-1 text-sm text-gray-400">No address yet</p>
                        @endif
                    </div>
                    <x-billing.status :subscription="$site->subscription" />
                </div>
                <div class="mt-5 flex flex-wrap gap-2">
                    <x-form.secondary-button size="sm" href="{{ route($site->template ? 'sites.edit' : 'sites.design', $site) }}">
                        {{ $site->isUsable() ? 'Design' : 'Pay to continue' }}
                    </x-form.secondary-button>
                    @if ($site->isPublished() && $site->canBeLive())
                        <x-form.secondary-button size="sm" href="{{ $site->publicUrl() }}" target="_blank" rel="noopener">View website</x-form.secondary-button>
                    @endif
                </div>
            </x-ui.card>
        @endforeach
    </div>
</x-layouts.app>
