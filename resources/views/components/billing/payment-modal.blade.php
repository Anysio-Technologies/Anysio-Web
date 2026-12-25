@props(['site', 'invoice' => null, 'payTo' => [], 'dismissible' => false])
{{--
    Pay for a website, like Anysio PMS: shows the invoice, the bank account and a receipt upload.
    Not dismissible when the free month (or paid period) is over: the designer stays locked until Anysio approves the receipt.
--}}
@php
    $payment = $invoice?->latestPayment;
    $pending = $payment?->status === 'pending';
    $title = $dismissible ? 'Pay in advance' : ($site->subscription?->trial_ends_at ? 'Your free month has ended' : 'Payment needed');
@endphp
<div x-data="{ open: @js(! $dismissible || $errors->payment->any() || session('open_payment')), dismissible: @js($dismissible), shake: false }"
     x-init="$watch('open', v => document.body.style.overflow = v ? 'hidden' : ''); if (open) document.body.style.overflow = 'hidden'"
     @open-payment.window="open = true"
     @keydown.escape.window="if (dismissible) open = false">
    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="payment-title">
            <x-ui.blur-overlay show="open" zIndex="z-[100]"
                onClose="if (dismissible) { open = false } else { shake = true; setTimeout(() => shake = false, 400) }" />

            <div class="relative z-[102] flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-[2rem] bg-white shadow-2xl" :class="{ 'animate-shake': shake }" @click.stop>
                <div class="flex items-start justify-between border-b border-gray-100 bg-gray-50/50 p-6">
                    <div>
                        <h3 id="payment-title" class="text-xl font-black text-slate-800">{{ $title }}</h3>
                        <p class="mt-1 text-sm text-slate-500">
                            @if ($dismissible && session('open_payment'))
                                Once Anysio approves your receipt, your paid month starts and you can publish {{ $site->name }}.
                            @elseif ($dismissible)
                                Pay before {{ $site->subscription?->end_date?->format('d/m/Y') }} to keep {{ $site->name }} online without a break.
                            @else
                                Pay the invoice to keep designing <strong>{{ $site->name }}</strong> and to put it back online for visitors.
                            @endif
                        </p>
                        @if ($invoice)
                            <p class="mt-2 text-xs font-bold uppercase tracking-widest text-slate-500">Invoice <span class="text-indigo-600">{{ $invoice->invoice_no }}</span></p>
                        @endif
                    </div>
                    <button type="button" x-show="dismissible" @click="open = false" aria-label="Close" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M6 18 18 6" /></svg>
                    </button>
                </div>

                <div class="flex-1 space-y-5 overflow-y-auto px-6 py-5">
                    @if (! $invoice)
                        {{-- Hub issues the invoice; it may not have arrived yet. --}}
                        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                            Your invoice is being prepared. Press <strong>Check again</strong> in a moment, or open your Anysio account's billing page.
                        </div>
                    @elseif ($pending)
                        <div class="py-6 text-center">
                            <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-amber-50">
                                <svg class="h-10 w-10 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0"/></svg>
                            </div>
                            <h4 class="mt-5 text-lg font-bold">Payment submitted</h4>
                            <p class="mt-2 text-sm text-slate-500">We received your receipt on {{ $payment->created_at->format('d/m/Y') }}. Anysio is checking it, usually within 1 to 2 working hours. Your website opens again as soon as it is approved.</p>
                        </div>
                    @else
                        @if ($payment?->status === 'rejected')
                            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4" role="alert">
                                <p class="font-semibold text-rose-700">Your last receipt was not accepted</p>
                                @if ($payment->remarks)<p class="mt-1 text-sm text-rose-600">{{ $payment->remarks }}</p>@endif
                            </div>
                        @endif

                        <section class="rounded-2xl border border-slate-200 p-5">
                            <h4 class="text-sm font-bold uppercase tracking-widest text-slate-500">1. Transfer the amount</h4>
                            <dl class="mt-4 space-y-2 text-sm">
                                <div class="flex justify-between gap-4"><dt class="text-slate-500">Amount due</dt><dd class="text-lg font-black text-slate-900">{{ \App\Support\Money::format($invoice->amount_balance, $invoice->currency) }}</dd></div>
                                <div class="flex justify-between gap-4"><dt class="text-slate-500">For</dt><dd class="text-right">{{ $invoice->description }}</dd></div>
                                @if ($invoice->due_date)
                                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Due</dt><dd>{{ $invoice->due_date->format('d/m/Y') }}</dd></div>
                                @endif
                                @if (! empty($payTo['bank_name']))
                                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Bank</dt><dd>{{ $payTo['bank_name'] }}</dd></div>
                                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Account name</dt><dd>{{ $payTo['bank_account_name'] ?? $payTo['company'] ?? 'Anysio' }}</dd></div>
                                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Account number</dt><dd class="font-mono font-semibold">{{ $payTo['bank_account_no'] }}</dd></div>
                                @else
                                    <p class="text-slate-500">The bank account is shown on your invoice in your Anysio account.</p>
                                @endif
                                <div class="flex justify-between gap-4"><dt class="text-slate-500">Reference</dt><dd class="font-mono">{{ $invoice->invoice_no }}</dd></div>
                            </dl>
                        </section>

                        <section class="rounded-2xl border border-slate-200 p-5">
                            <h4 class="text-sm font-bold uppercase tracking-widest text-slate-500">2. Upload your receipt</h4>
                            <x-form.form method="POST" action="{{ route('invoices.payments.store', $invoice) }}" enctype="multipart/form-data" :autofocus="false" class="mt-4 space-y-4">
                                <div>
                                    <x-form.input-label for="receipt" value="Receipt (JPG, PNG or PDF, up to 5 MB)" />
                                    <x-form.file-input id="receipt" name="receipt" accept=".jpg,.jpeg,.png,.pdf" required />
                                    <x-form.input-error :messages="$errors->payment->get('receipt')" class="mt-2" />
                                </div>
                                <div>
                                    <x-form.input-label for="reference" value="Transfer reference (optional)" />
                                    <x-form.text-input id="reference" name="reference" maxlength="100" :value="old('reference')" />
                                    <x-form.input-error :messages="$errors->payment->get('reference')" class="mt-2" />
                                </div>
                                <x-form.primary-button loading="loading" class="w-full">Send receipt</x-form.primary-button>
                            </x-form.form>
                        </section>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 bg-gray-50/50 px-6 py-4">
                    <form method="POST" action="{{ route('billing.refresh') }}">
                        @csrf
                        <x-form.secondary-button type="submit" size="sm">Check again</x-form.secondary-button>
                    </form>
                    <div class="flex gap-2">
                        @if (! $dismissible && auth()->user()->sites()->count() > 1)
                            <x-form.secondary-button size="sm" href="{{ route('home', ['all' => 1]) }}">My websites</x-form.secondary-button>
                        @endif
                        @unless ($dismissible)
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-form.secondary-button type="submit" size="sm">Sign out</x-form.secondary-button>
                            </form>
                        @endunless
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
