<x-layouts.app :title="$site->name">
    <x-ui.page-header :title="$site->name" :subtitle="$site->user->name.' · '.$site->user->email">
        <x-slot name="actions">
            <a href="{{ route('admin.websites.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-900">Back to all websites</a>
            @if ($site->template)
                <x-form.secondary-button href="{{ route('sites.preview', $site) }}" target="_blank" rel="noopener">Preview draft</x-form.secondary-button>
            @endif
            <x-form.secondary-button href="{{ route($site->template ? 'sites.edit' : 'sites.design', $site) }}">Edit website</x-form.secondary-button>
        </x-slot>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card title="Website">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Address</dt><dd class="text-right">{{ $site->publicUrl() ? preg_replace('#^https?://#', '', $site->publicUrl()) : 'No address yet' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Visitors</dt><dd><x-site.visibility :site="$site" /></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Last published</dt><dd>{{ $site->published_at?->format('d/m/Y H:i') ?? 'Never' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Created</dt><dd>{{ $site->created_at->format('d/m/Y') }}</dd></div>
            </dl>
            @if ($site->isPublished())
                <x-form.form method="DELETE" action="{{ route('sites.unpublish', $site) }}" :autofocus="false" class="mt-5 border-t border-gray-100 pt-4">
                    <x-form.secondary-button type="submit" size="sm">Take offline</x-form.secondary-button>
                    <p class="mt-2 text-xs text-gray-500">Visitors stop seeing it. The customer's draft is kept and can be published again.</p>
                </x-form.form>
            @endif
        </x-ui.card>

        <x-ui.card title="Customer and plan" subtitle="Managed in Anysio Hub.">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Account</dt><dd>{{ $site->user->isActive() ? 'Active' : 'Paused' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Plan</dt><dd class="text-right">{{ $site->subscription?->plan_name ?? 'No plan' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Status</dt><dd><x-billing.status :subscription="$site->subscription" /></dd></div>
                @if ($invoice)
                    <div class="flex justify-between gap-4"><dt class="text-gray-500">To pay</dt><dd class="text-right">{{ $invoice->invoice_no }} · {{ \App\Support\Money::format($invoice->amount_balance, $invoice->currency) }}</dd></div>
                @endif
            </dl>
            <div class="mt-5 flex flex-wrap gap-2 border-t border-gray-100 pt-4">
                <x-form.secondary-button size="sm" href="{{ $accountUrl }}" target="_blank" rel="noopener">Account in Hub</x-form.secondary-button>
                @if ($subscriptionUrl)
                    <x-form.secondary-button size="sm" href="{{ $subscriptionUrl }}" target="_blank" rel="noopener">Plan and invoices in Hub</x-form.secondary-button>
                @endif
            </div>
        </x-ui.card>

        <x-ui.card title="Changes by Anysio" subtitle="What system admins did on this website. The latest 20." class="lg:col-span-2">
            <ul class="divide-y divide-gray-100 text-sm">
                @forelse ($activities as $activity)
                    <li class="flex flex-wrap justify-between gap-2 py-2">
                        <span>{{ $activity->label() }}</span>
                        <span class="text-gray-500">{{ $activity->user?->name ?? 'Deleted account' }} · {{ $activity->created_at->format('d/m/Y H:i') }}</span>
                    </li>
                @empty
                    <li class="py-2 text-gray-500">No changes by a system admin yet.</li>
                @endforelse
            </ul>
        </x-ui.card>
    </div>
</x-layouts.app>
