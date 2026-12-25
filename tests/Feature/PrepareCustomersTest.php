<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use App\Services\Hub\HubException;
use App\Services\Hub\HubSync;
use App\Services\Sites\Builder\EditorPayload;
use App\Services\Sites\Builder\PageSchema;
use App\Services\Sites\Prepared\PreparedCustomerCatalog;
use App\Services\Sites\Prepared\PreparedWebsites;
use App\Services\Sites\TemplateCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/** Websites Anysio prepares for businesses that have not signed up yet. */
class PrepareCustomersTest extends TestCase
{
    use RefreshDatabase;

    /** What the fake Hub remembers for each prepared account. @var array<string, array> */
    private array $subscriptions = [];

    private int $refusals = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Http::fake([
            'hub.anysio.test/oauth/token' => Http::response(['access_token' => 'server', 'expires_in' => 3600]),
            'hub.anysio.test/api/v1/accounts/prepare' => function (Request $request) {
                if ($this->refusals > 0) {
                    $this->refusals--;

                    return Http::response(['message' => 'Too Many Attempts.'], 429);
                }
                $key = $request['key'];
                $this->subscriptions[$key] ??= [
                    'id' => "sub-{$key}", 'user_id' => "user-{$key}", 'product' => HubSync::PRODUCT, 'reference' => '',
                    'label' => $request['name'], 'status' => 'trialing', 'plan' => ['name' => 'Monthly'], 'currency' => 'THB',
                    'price' => 40000, 'trial_ends_at' => null, 'start_date' => '2026-12-25', 'end_date' => null,
                ];

                return Http::response(['user' => [
                    'id' => "user-{$key}", 'name' => $request['name'], 'email' => "web.{$key}@no-email.invalid",
                    'country' => $request['country'], 'status' => 'active',
                ], 'subscription' => $this->subscriptions[$key]]);
            },
            'hub.anysio.test/api/v1/accounts/*/subscriptions/*' => function (Request $request) {
                $key = substr($request->url(), strrpos($request->url(), 'sub-') + 4);

                return Http::response(['subscription' => $this->subscriptions[$key] = $request->data() + $this->subscriptions[$key]]);
            },
        ]);
    }

    public function test_every_prepared_file_is_a_valid_website_with_its_own_address(): void
    {
        $catalog = app(PreparedCustomerCatalog::class);
        $addresses = [];
        foreach ($catalog->keys() as $key) {
            $customer = $catalog->find($key);
            $page = app(PreparedWebsites::class)->page($customer);
            $this->assertNotEmpty($page['sections'], $key);
            // Opening the website in the editor and saving it changes nothing, line breaks included.
            $design = app(TemplateCatalog::class)->find($customer->design);
            $this->assertEquals($page, app(PageSchema::class)->clean(EditorPayload::document($page), $design, new Site), $key);
            // Files hold plain text, like the editor's boxes: tags would show up as text on the website.
            $this->assertDoesNotMatchRegularExpression('/<[a-z\/]|&amp;/i', json_encode($customer->page, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), $key);
            $addresses[] = $customer->address;
        }
        $this->assertCount(50, array_unique($addresses));

        $this->artisan('sites:prepare-customers', ['--check' => true])->assertSuccessful();
        Http::assertNothingSent();
        $this->assertDatabaseEmpty('sites');
    }

    public function test_it_creates_the_account_and_an_unpublished_website_whose_free_month_has_not_started(): void
    {
        $this->artisan('sites:prepare-customers', ['customer' => ['sarah-guest-house']])->assertSuccessful();

        $site = Site::sole();
        $this->assertSame('Sarah Guest House', $site->name);
        $this->assertSame('sarah-guest-house', $site->subdomain);
        $this->assertNull($site->published);
        $this->assertSame('web.sarah-guest-house@no-email.invalid', $site->user->email);
        $this->assertSame($site->id, $this->subscriptions['sarah-guest-house']['reference']);
        $this->assertSame('trialing', $site->subscription->status);
        $this->assertNull($site->subscription->trial_ends_at);
        $this->assertNull($site->subscription->end_date);

        $admin = User::factory()->create(['is_platform_admin' => true]);
        $this->actingAs($admin)->get(route('admin.websites.index'))->assertOk()->assertSee('Sarah Guest House');
        $this->get(route('sites.preview', $site))->assertOk()->assertSee('Sarah Guest House');
    }

    public function test_running_it_again_keeps_changes_unless_the_draft_is_put_back(): void
    {
        $run = ['customer' => ['sarah-guest-house']];
        $this->artisan('sites:prepare-customers', $run)->assertSuccessful();
        $site = Site::sole();
        $prepared = $site->page;
        $edited = $prepared;
        $edited['settings']['tagline'] = 'Changed in the editor';
        $site->update(['page' => $edited]);

        $this->artisan('sites:prepare-customers', $run)->assertSuccessful();
        $this->assertSame('Changed in the editor', Site::sole()->page['settings']['tagline']);

        $this->artisan('sites:prepare-customers', $run + ['--refresh' => true])
            ->expectsConfirmation('This replaces the drafts of 1 website(s). Changes made in the editor are lost. Continue?', 'yes')
            ->assertSuccessful();
        $this->assertSame($prepared['settings']['tagline'], Site::sole()->page['settings']['tagline']);

        $site->delete();
        $this->artisan('sites:prepare-customers', $run)->expectsOutputToContain('deleted')->assertSuccessful();
        $this->assertSoftDeleted($site);
        $this->assertSame(1, Site::withTrashed()->count());
    }

    public function test_an_address_somebody_has_is_left_empty(): void
    {
        Site::factory()->create(['subdomain' => 'sarah-guest-house']);
        $this->artisan('sites:prepare-customers', ['customer' => ['sarah-guest-house']])->assertSuccessful();

        $this->assertNull(Site::where('name', 'Sarah Guest House')->sole()->subdomain);
    }

    public function test_it_waits_when_hub_is_busy_and_reports_what_failed(): void
    {
        Sleep::fake();
        $this->refusals = 1;
        $this->artisan('sites:prepare-customers', ['customer' => ['sarah-guest-house']])->assertSuccessful();
        Sleep::assertSleptTimes(1);

        $this->refusals = 99;
        $this->artisan('sites:prepare-customers', ['customer' => ['elsas-homestay', 'not-in-the-list']])
            ->expectsOutputToContain(HubException::unavailable()->getMessage())
            ->expectsOutputToContain('There is no prepared website called not-in-the-list.')
            ->assertFailed();
        $this->assertSame(1, Site::count());
    }
}
