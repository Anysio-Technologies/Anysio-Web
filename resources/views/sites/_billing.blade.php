{{-- Payment pop-up for this website: locked when the free month or paid period is over, a reminder when an invoice is ready early. --}}
@php
    $subscription = $site->subscription;
    $invoice = $subscription?->openInvoice()?->load('latestPayment');
    $payTo = app(\App\Services\Hub\HubSync::class)->payTo();
@endphp
@if (! $site->isUsable())
    <x-billing.payment-modal :site="$site" :invoice="$invoice" :pay-to="$payTo" />
@elseif ($invoice)
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <span>
            @if ($invoice->awaitingReview())
                Thank you, your receipt for invoice {{ $invoice->invoice_no }} is being checked.
            @else
                {{ $subscription->isOnTrial() ? 'Your free month ends' : 'Your plan renews' }} on {{ $subscription->end_date?->format('d/m/Y') }}.
                Invoice {{ $invoice->invoice_no }} ({{ \App\Support\Money::format($invoice->amount_balance, $invoice->currency) }}) is ready.
            @endif
        </span>
        @unless ($invoice->awaitingReview())
            <x-form.primary-button type="button" size="sm" @click="$dispatch('open-payment')">Pay now</x-form.primary-button>
        @endunless
    </div>
    <x-billing.payment-modal :site="$site" :invoice="$invoice" :pay-to="$payTo" :dismissible="true" />
@endif
