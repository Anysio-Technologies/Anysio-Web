<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentWallTest extends TestCase
{
    use RefreshDatabase;

    public function test_after_the_free_month_the_designer_shows_the_payment_pop_up(): void
    {
        $site = Site::factory()->lapsed()->create();
        $invoice = Invoice::factory()->create(['subscription_id' => $site->subscription->id, 'invoice_no' => 'INV-000123']);

        $this->actingAs($site->user)->get(route('sites.edit', $site))->assertOk()
            ->assertSee('Your free month has ended')
            ->assertSee('INV-000123')
            ->assertSee('RM 250.00')
            ->assertSee('Upload your receipt')
            ->assertSee('open: true', false);
    }

    public function test_changes_are_blocked_until_paid(): void
    {
        $site = Site::factory()->lapsed()->create(['subdomain' => 'locked-site']);
        $this->actingAs($site->user);

        $this->putJson(route('sites.content.update', $site), ['name' => 'New', 'page' => ['sections' => []]])->assertForbidden();
        $this->put(route('sites.address.update', $site), ['subdomain' => 'other-name'])->assertForbidden();
        $this->post(route('sites.publish', $site))->assertForbidden();
        $this->put(route('sites.design.update', $site), ['template' => 'sarah-guest-house'])->assertForbidden();
    }

    public function test_an_early_invoice_during_the_free_month_is_a_reminder_not_a_lock(): void
    {
        $site = Site::factory()->onTrial(5)->create();
        Invoice::factory()->create(['subscription_id' => $site->subscription->id, 'invoice_no' => 'INV-000777']);

        $this->actingAs($site->user)->get(route('sites.edit', $site))->assertOk()
            ->assertSee('Your free month ends on')
            ->assertSee('Pay now')
            ->assertSee('open: false', false);
    }

    public function test_uploading_a_receipt_sends_it_to_hub(): void
    {
        Storage::fake('local');
        Http::fake([
            'hub.anysio.test/oauth/token' => Http::response(['access_token' => 'server', 'expires_in' => 3600]),
            'hub.anysio.test/api/v1/accounts/*/invoices/*/payments' => Http::response(['payment' => ['status' => 'pending']], 201),
        ]);
        $site = Site::factory()->lapsed()->create();
        $invoice = Invoice::factory()->create(['subscription_id' => $site->subscription->id]);

        $this->actingAs($site->user)->from(route('sites.edit', $site))->post(route('invoices.payments.store', $invoice), [
            'receipt' => UploadedFile::fake()->image('receipt.jpg'),
            'reference' => 'MBB123',
        ])->assertRedirect(route('sites.edit', $site))->assertSessionHasNoErrors();

        $payment = $invoice->payments()->sole();
        $this->assertSame('pending', $payment->status);
        Storage::disk('local')->assertExists($payment->proof_path);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), "/invoices/{$invoice->id}/payments")
            && collect($r->data())->firstWhere('name', 'id')['contents'] === $payment->id);

        $this->get(route('sites.edit', $site))->assertSee('Payment submitted');
        // A second upload while one waits is not sent.
        $this->post(route('invoices.payments.store', $invoice), ['receipt' => UploadedFile::fake()->image('again.jpg')]);
        $this->assertSame(1, $invoice->payments()->count());
    }

    public function test_hub_refusing_the_receipt_keeps_nothing(): void
    {
        Storage::fake('local');
        Http::fake([
            'hub.anysio.test/oauth/token' => Http::response(['access_token' => 'server', 'expires_in' => 3600]),
            'hub.anysio.test/*' => Http::response(['message' => 'A receipt for this invoice is already waiting for review.'], 422),
        ]);
        $site = Site::factory()->lapsed()->create();
        $invoice = Invoice::factory()->create(['subscription_id' => $site->subscription->id]);

        $this->actingAs($site->user)->post(route('invoices.payments.store', $invoice), ['receipt' => UploadedFile::fake()->image('r.png')])
            ->assertSessionHasErrorsIn('payment', 'receipt');
        $this->assertSame(0, $invoice->payments()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_only_images_and_pdfs_are_accepted(): void
    {
        $site = Site::factory()->lapsed()->create();
        $invoice = Invoice::factory()->create(['subscription_id' => $site->subscription->id]);

        $this->actingAs($site->user)->post(route('invoices.payments.store', $invoice), [
            'receipt' => UploadedFile::fake()->create('evil.html', 10, 'text/html'),
        ])->assertSessionHasErrorsIn('payment', 'receipt');
    }

    public function test_someone_elses_invoice_is_not_found(): void
    {
        $invoice = Invoice::factory()->create();
        $other = Site::factory()->lapsed()->create();

        $this->actingAs($other->user)->post(route('invoices.payments.store', $invoice), [
            'receipt' => UploadedFile::fake()->image('r.png'),
        ])->assertNotFound();
    }
}
