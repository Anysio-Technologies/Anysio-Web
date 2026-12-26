<?php

namespace Tests\Feature;

use App\Models\AdminActivity;
use App\Models\Site;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Hub\HubSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\FakesHub;
use Tests\TestCase;

/** A system admin (admin access on Hub) manages every customer's website. */
class AdminWebsitesTest extends TestCase
{
    use FakesHub, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_platform_admin' => true]);
    }

    public function test_admin_without_a_plan_lands_on_all_websites(): void
    {
        $site = Site::factory()->onTrial()->create(['name' => 'Sarah Guest House']);

        $this->actingAs($this->admin)->get(route('home'))->assertRedirect(route('admin.websites.index'));
        $this->get(route('admin.websites.index'))->assertOk()
            ->assertSee('Sarah Guest House')->assertSee($site->user->email)->assertSee(route('sites.edit', $site));
        $this->get(route('admin.websites.show', $site))->assertOk()
            ->assertSee('https://hub.anysio.test/admin/users/'.$site->user->hub_user_id)
            ->assertSee('https://hub.anysio.test/admin/subscriptions/'.$site->subscription->id);
    }

    public function test_customers_do_not_get_admin_pages_or_other_websites(): void
    {
        $site = Site::factory()->onTrial()->create();
        $this->get(route('admin.websites.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create());
        $this->get(route('admin.websites.index'))->assertNotFound();
        $this->get(route('admin.websites.show', $site))->assertNotFound();
        $this->get(route('sites.edit', $site))->assertNotFound();
        $this->get(route('sites.preview', $site))->assertNotFound();

        // The owner has their designer, not the admin pages.
        $this->actingAs($site->user)->get(route('admin.websites.show', $site))->assertNotFound();
        $this->get(route('sites.edit', $site))->assertOk()->assertDontSee('All websites')->assertDontSee('as system admin');
    }

    public function test_search_and_status_find_websites(): void
    {
        $live = Site::factory()->onTrial()->published('sarah-house')->create(['name' => 'Alpha']);
        $lapsed = Site::factory()->lapsed()->published('beta')->create(['name' => 'Beta']);
        $paid = Site::factory()->for(User::factory()->create(['email' => 'boss@gamma.test']))->create(['name' => 'Gamma']);
        Subscription::factory()->for($paid->user)->create(['site_id' => $paid->id, 'status' => 'active', 'end_date' => null]);
        $this->actingAs($this->admin);

        $found = fn (array $query) => $this->get(route('admin.websites.index', $query))->assertOk()->viewData('sites')->pluck('name')->sort()->values()->all();
        $this->assertSame(['Alpha'], $found(['search' => 'sarah-h']));
        $this->assertSame(['Gamma'], $found(['search' => 'boss@gamma']));
        $this->assertSame([], $found(['search' => '%%']));
        $this->assertSame(['Alpha'], $found(['status' => 'live']));
        $this->assertSame(['Alpha'], $found(['status' => 'trial']));
        $this->assertSame(['Gamma'], $found(['status' => 'draft']));
        $this->assertSame(['Gamma'], $found(['status' => 'paid']));
        $this->assertSame(['Beta'], $found(['status' => 'unpaid']));
        $this->assertCount(3, $found([]));
    }

    public function test_admin_edits_and_publishes_a_customers_website_and_it_is_recorded(): void
    {
        $this->fakeHubGoLive();
        $site = Site::factory()->onTrial()->create(['subdomain' => 'sarah']);
        $this->actingAs($this->admin);

        $this->get(route('sites.edit', $site))->assertOk()->assertSee('as system admin')->assertSee($site->user->name);
        $this->get(route('sites.preview', $site))->assertOk();
        $this->assertSame(0, AdminActivity::count(), 'Looking is not a change.');

        $this->put(route('sites.design.update', $site), ['template' => 'chedi-home'])->assertRedirect(route('sites.edit', $site));
        $this->put(route('sites.address.update', $site), ['subdomain' => 'www'])->assertSessionHasErrorsIn('address', 'subdomain');
        $this->post(route('sites.publish', $site), ['confirm_sample' => 1])->assertSessionHasNoErrors();

        $this->assertTrue($site->fresh()->isPublished());
        $this->assertNotSame($this->admin->id, $site->fresh()->user_id);
        $this->assertSame(['sites.design.update', 'sites.publish'], AdminActivity::orderBy('id')->pluck('action')->all(), 'The refused address is not recorded.');
        $this->get(route('admin.websites.show', $site))->assertSee('Changed the design')->assertSee($this->admin->name);

        $this->delete(route('sites.unpublish', $site));
        $this->assertFalse($site->fresh()->isPublished());
    }

    public function test_the_owners_own_changes_are_not_recorded(): void
    {
        $site = Site::factory()->onTrial()->create();
        $this->actingAs($site->user)->put(route('sites.design.update', $site), ['template' => 'chedi-home'])->assertRedirect();

        $this->assertSame(0, AdminActivity::count());
    }

    /** An unpaid website can be fixed by an admin, but only the customer's payment puts it online. */
    public function test_admin_can_edit_an_unpaid_website_but_not_publish_or_pay_for_it(): void
    {
        $site = Site::factory()->lapsed()->create(['subdomain' => 'sarah']);
        $this->actingAs($this->admin);

        $this->get(route('sites.edit', $site))->assertOk()->assertDontSee('Your free month has ended');
        $this->put(route('sites.design.update', $site), ['template' => 'chedi-home'])->assertRedirect(route('sites.edit', $site));
        $this->post(route('sites.publish', $site), ['confirm_sample' => 1])->assertForbidden();
        $this->post(route('sites.pay-early', $site))->assertForbidden();
        $this->assertFalse($site->fresh()->isPublished());
        $this->assertSame(1, AdminActivity::count(), 'Refused actions are not recorded as done.');
    }

    public function test_a_website_without_a_plan_can_be_opened_by_an_admin(): void
    {
        $site = Site::factory()->create();

        $this->actingAs($this->admin)->get(route('sites.edit', $site))->assertOk();
        $this->get(route('admin.websites.show', $site))->assertOk()->assertSee('No plan');
        $this->post(route('sites.publish', $site))->assertForbidden();
    }

    public function test_a_free_month_that_has_not_started_is_shown_as_such(): void
    {
        $site = Site::factory()->create();
        Subscription::factory()->for($site->user)->create(['site_id' => $site->id, 'trial_ends_at' => null, 'end_date' => null]);

        $this->actingAs($this->admin)->get(route('admin.websites.index'))->assertSee('Free month not started');
    }

    /** Otherwise it would be online for free with no end date. */
    public function test_a_prepared_website_can_be_edited_but_not_published_until_its_free_month_starts(): void
    {
        $this->fakeHubGoLive();
        $site = Site::factory()->freeMonthNotStarted()->create(['subdomain' => 'sarah']);

        foreach ([$site->user, $this->admin] as $user) {
            $this->actingAs($user)->put(route('sites.design.update', $site), ['template' => 'chedi-home'])->assertRedirect(route('sites.edit', $site));
            $this->post(route('sites.publish', $site), ['confirm_sample' => '1'])->assertForbidden();
            $this->get(route('sites.edit', $site))->assertOk()->assertSee('The free month has not started yet');
        }
        $this->assertFalse($site->fresh()->isPublished());

        $site->subscription->update(['trial_ends_at' => today()->addDays(30), 'start_date' => today(), 'end_date' => today()->addDays(30)]);
        $this->actingAs($site->user)->get(route('sites.edit', $site))->assertDontSee('The free month has not started yet');
        $this->post(route('sites.publish', $site), ['confirm_sample' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue($site->fresh()->isPublished());
    }

    public function test_visitors_do_not_see_a_website_published_before_its_free_month_started(): void
    {
        $site = Site::factory()->freeMonthNotStarted()->published('sarah')->create();

        $this->get('http://sarah.anysio.test/')->assertStatus(503);
        $this->get('http://sarah.anysio.test/robots.txt')->assertSee('Disallow: /');
        $this->get('http://sarah.anysio.test/sitemap.xml')->assertNotFound();
        $this->actingAs($this->admin)->get(route('admin.websites.show', $site))->assertSee('Off until the free month starts');
        $this->assertCount(0, $this->get(route('admin.websites.index', ['status' => 'live']))->viewData('sites'));

        $site->subscription->update(['trial_ends_at' => today()->addDays(30), 'end_date' => today()->addDays(30)]);
        $this->get('http://sarah.anysio.test/')->assertOk();
    }

    public function test_removing_admin_access_on_hub_ends_it_here_even_when_an_older_event_comes_late(): void
    {
        $hubUser = fn (bool $admin, $at) => [
            'id' => $this->admin->hub_user_id, 'name' => 'Admin', 'email' => 'admin@example.com', 'status' => 'active',
            'email_verified_at' => now()->toIso8601String(), 'is_platform_admin' => $admin, 'updated_at' => $at->toIso8601String(),
        ];
        app(HubSync::class)->syncUserIfKnown($hubUser(false, now()));
        app(HubSync::class)->syncUserIfKnown($hubUser(true, now()->subMinutes(5)));

        $this->actingAs($this->admin->fresh())->get(route('admin.websites.index'))->assertNotFound();
    }
}
