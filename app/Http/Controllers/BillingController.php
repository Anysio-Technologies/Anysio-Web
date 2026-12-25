<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitPaymentRequest;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Site;
use App\Services\Hub\HubClient;
use App\Services\Hub\HubException;
use App\Services\Hub\HubSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Paying for a website: upload the bank-transfer receipt (sent to Hub for review), or check Hub again. */
class BillingController extends Controller
{
    public function submitPayment(SubmitPaymentRequest $request, Invoice $invoice, HubClient $hub): RedirectResponse
    {
        abort_unless($invoice->user_id === $request->user()->id, 404);
        if (! $invoice->isOpen()) {
            return back()->with('status', 'This invoice is already settled.');
        }
        if ($invoice->awaitingReview()) {
            return back()->with('status', 'Your receipt is already waiting for review.');
        }

        $file = $request->file('receipt');
        $payment = new InvoicePayment(['user_id' => $request->user()->id, 'reference' => $request->validated('reference')]);
        $payment->id = strtolower((string) Str::ulid());
        $payment->proof_path = $file->storeAs('receipts/'.$invoice->id, $payment->id.'.'.$file->extension(), 'local');

        try {
            // Hub keeps the receipt with the same id, so a retry is recognised, not counted twice.
            $hub->submitPayment($request->user()->hub_user_id, $invoice->id, $payment->id, (string) $file->get(),
                'receipt-'.$invoice->invoice_no.'.'.$file->extension(), $payment->reference);
        } catch (HubException $e) {
            Storage::disk('local')->delete($payment->proof_path);
            throw ValidationException::withMessages(['receipt' => $e->getMessage()])->errorBag('payment');
        }

        DB::transaction(fn () => $invoice->payments()->save($payment));

        return back()->with('status', 'Thank you. Your receipt was sent. Anysio usually checks it within 1 to 2 working hours.');
    }

    /** "Pay now" during the free month: gets the first invoice from Hub and opens the payment pop-up. */
    public function payEarly(Site $site, HubClient $hub, HubSync $sync): RedirectResponse
    {
        $this->authorize('update', $site);
        try {
            $sync->syncInvoice($hub->earlyInvoice($site->user->hub_user_id, $site->subscription->id), $site->user);
        } catch (HubException $e) {
            throw ValidationException::withMessages(['hub' => $e->getMessage()])->errorBag('publish');
        }

        return back()->with('tab', 'publish')->with('open_payment', true)
            ->with('status', 'Your invoice is ready. You can publish as soon as Anysio has approved your receipt.');
    }

    /** "Check again": pulls the latest subscription and invoice state from Hub. */
    public function refresh(Request $request, HubSync $sync): RedirectResponse
    {
        try {
            $sync->refresh($request->user());
        } catch (HubException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Updated from your Anysio account.');
    }
}
