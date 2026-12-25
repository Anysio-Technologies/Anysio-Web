<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Services\Sites\Builder\SitePages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\FakesHub;
use Tests\TestCase;

/** A new account can't put the same business online for another free month. */
class RepeatedFreeMonthTest extends TestCase
{
    use FakesHub, RefreshDatabase;

    private function readySite(): Site
    {
        $site = Site::factory()->onTrial()->create(['subdomain' => 'ali-bakery']);
        $page = app(SitePages::class)->draft($site);
        $page['settings']['phones'] = [['label' => 'Shop', 'display' => '012-345 6789', 'e164' => '+60123456789', 'whatsapp' => true]];
        $page['settings']['locations'] = [['name' => 'Shop', 'address' => 'Penang']];
        $page['settings']['facebook'] = '';
        $site->update(['page' => $page]);

        return $site->fresh();
    }

    public function test_publishing_sends_the_business_details_without_the_sample_ones(): void
    {
        $this->fakeHubGoLive();
        $site = $this->readySite();
        $this->assertNotEmpty($site->page['settings']['emails'], 'still the design\'s sample email');

        $this->actingAs($site->user)->post(route('sites.publish', $site), ['confirm_sample' => '1'])->assertSessionHasNoErrors();

        $this->assertTrue($site->fresh()->isPublished());
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), "/subscriptions/{$site->subscription->id}/trial-claims")
            && $r['identifiers'] === ['host' => ['ali-bakery.'.config('sites.public_domain')], 'phone' => ['+60123456789'], 'email' => []]);
    }

    public function test_a_business_that_had_its_free_month_cannot_publish_and_can_pay_now(): void
    {
        $site = $this->readySite();
        $this->fakeHubGoLive(['host', 'phone'], ['hub.anysio.test/api/v1/accounts/*/subscriptions/*/invoice' => Http::response(['invoice' => [
            'id' => '01kd00000000000000000000aa', 'product' => 'web', 'subscription_id' => $site->subscription->id, 'user_id' => $site->user->hub_user_id,
            'currency' => 'MYR', 'invoice_no' => 'SUB-202612-0009', 'description' => 'Anysio Web', 'total_amount' => 25000, 'amount_paid' => 0,
            'amount_balance' => 25000, 'status' => 'unpaid', 'due_date' => today()->addWeek()->toDateString(), 'payments' => [],
        ]])]);
        $edit = route('sites.edit', $site);

        $this->actingAs($site->user)->from($edit)->post(route('sites.publish', $site), ['confirm_sample' => '1'])
            ->assertRedirect($edit)->assertSessionHasErrorsIn('publish', 'free_month');
        $this->assertFalse($site->fresh()->isPublished());
        $this->get($edit)->assertSee('Another Anysio account already used this website address and phone number')->assertSee(route('sites.pay-early', $site));

        $this->from($edit)->post(route('sites.pay-early', $site))->assertRedirect($edit)->assertSessionHasNoErrors();
        $this->get($edit)->assertSee('SUB-202612-0009')->assertSee('open: true', false)->assertSee('Upload your receipt');
    }

    public function test_a_live_website_cannot_move_to_a_used_address(): void
    {
        $this->fakeHubGoLive(['host']);
        $site = Site::factory()->onTrial()->published('new-name')->create();

        $this->actingAs($site->user)->put(route('sites.address.update', $site), ['subdomain' => 'ali-bakery'])->assertSessionHasErrorsIn('publish', 'free_month');
        $this->assertSame('new-name', $site->fresh()->subdomain);
    }

    public function test_when_hub_is_down_a_free_month_waits_but_a_paid_website_publishes(): void
    {
        Http::fake(['*' => Http::response([], 503)]);
        $site = $this->readySite();
        $this->actingAs($site->user);

        $this->post(route('sites.publish', $site), ['confirm_sample' => '1'])->assertSessionHasErrorsIn('publish', 'hub');
        $this->assertFalse($site->fresh()->isPublished());

        $site->subscription->update(['status' => 'active']);
        $this->post(route('sites.publish', $site), ['confirm_sample' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue($site->fresh()->isPublished());
    }

    public function test_only_the_owner_can_ask_to_pay_early(): void
    {
        $this->actingAs(Site::factory()->onTrial()->create()->user)->post(route('sites.pay-early', $this->readySite()))->assertNotFound();
    }
}
