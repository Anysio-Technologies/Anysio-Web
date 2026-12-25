<x-layouts.app title="All websites">
    <x-ui.page-header title="All websites" subtitle="Every customer's website. Accounts, plans and payments are managed in Anysio Hub.">
        <x-slot name="actions">
            <x-form.secondary-button href="{{ config('hub.url') }}/admin/subscriptions?product=web">Subscriptions in Hub</x-form.secondary-button>
        </x-slot>
    </x-ui.page-header>

    <form method="GET" action="{{ route('admin.websites.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-80">
            <x-form.input-label for="search" value="Search" />
            <x-form.text-input id="search" name="search" :value="$search" placeholder="Website, address, customer or email" class="mt-1" />
        </div>
        <div class="w-full sm:w-48">
            <x-form.input-label for="status" value="Status" />
            <select id="status" name="status" class="mt-1 h-[38px] w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">All</option>
                @foreach (\App\Models\Site::STANDINGS as $key => $label)
                    <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <x-form.primary-button type="submit">Apply</x-form.primary-button>
            <x-form.secondary-button href="{{ route('admin.websites.index') }}">Reset</x-form.secondary-button>
        </div>
    </form>

    <x-ui.table :headers="['Website', 'Customer', 'Plan', 'Visitors', 'Updated', 'Actions']">
        @forelse ($sites as $site)
            <tr class="hover:bg-indigo-50">
                <td class="px-4 py-3">
                    <a href="{{ route('admin.websites.show', $site) }}" class="font-medium text-indigo-600 hover:text-indigo-900">{{ $site->name }}</a>
                    <p class="text-xs text-gray-500">{{ $site->publicUrl() ? preg_replace('#^https?://#', '', $site->publicUrl()) : 'No address yet' }}</p>
                </td>
                <td class="px-4 py-3 text-gray-700">{{ $site->user->name }}<p class="text-xs text-gray-500">{{ $site->user->email }}</p></td>
                <td class="px-4 py-3"><x-billing.status :subscription="$site->subscription" /></td>
                <td class="px-4 py-3 text-gray-700"><x-site.visibility :site="$site" /></td>
                <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $site->updated_at->format('d/m/Y') }}</td>
                <td class="px-4 py-3">
                    <div class="flex gap-2">
                        <x-form.secondary-button size="sm" href="{{ route($site->template ? 'sites.edit' : 'sites.design', $site) }}">Edit</x-form.secondary-button>
                        @if ($site->template)
                            <x-form.secondary-button size="sm" href="{{ route('sites.preview', $site) }}" target="_blank" rel="noopener">Preview</x-form.secondary-button>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <x-ui.empty-row colspan="6" message="No websites found. A customer's website appears here after they first open Anysio Web." />
        @endforelse
    </x-ui.table>
    <div class="mt-4">{{ $sites->links() }}</div>
</x-layouts.app>
