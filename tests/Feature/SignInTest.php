<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class SignInTest extends TestCase
{
    use RefreshDatabase;

    private const HUB_USER = '01jfhub0000000000000000000';

    private const SUBSCRIPTION = '01jfsub0000000000000000000';

    public function test_sign_in_redirects_to_hub_with_pkce(): void
    {
        $response = $this->get('http://web.anysio.test/auth/hub/redirect');

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://hub.anysio.test/oauth/authorize?', $location);
        $this->assertStringContainsString('code_challenge_method=S256', $location);
        $this->assertNotNull(session('hub.oauth.verifier'));
    }

    /** "Add Anysio Web" on Hub: sign in, a website is made for the free month, and the customer lands in the designer. */
    public function test_new_customer_goes_straight_into_the_designer(): void
    {
        $this->fakeHub();

        $this->withSession(['hub.oauth' => ['state' => 'abc', 'verifier' => str_repeat('v', 64)]])
            ->get('http://web.anysio.test/auth/hub/callback?code=xyz&state=abc')
            ->assertRedirect('http://web.anysio.test');

        $user = User::where('hub_user_id', self::HUB_USER)->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('trialing', Subscription::findOrFail(self::SUBSCRIPTION)->status);

        $response = $this->get('http://web.anysio.test/');
        $site = Site::where('user_id', $user->id)->firstOrFail();
        $response->assertRedirect(route('sites.design', $site));
        $this->assertSame($site->id, Subscription::findOrFail(self::SUBSCRIPTION)->site_id);
        Http::assertSent(fn (Request $r) => $r->method() === 'PATCH'
            && str_ends_with($r->url(), '/subscriptions/'.self::SUBSCRIPTION) && $r['reference'] === $site->id);

        $this->get(route('sites.design', $site))->assertOk()->assertSee('Choose a design')->assertDontSee('Your free month has ended');
    }

    /** The live firewall blocks PHP's default user agent, so every call to Hub must name this app. */
    public function test_calls_to_hub_name_this_app(): void
    {
        $this->fakeHub();

        $this->withSession(['hub.oauth' => ['state' => 'abc', 'verifier' => str_repeat('v', 64)]])
            ->get('http://web.anysio.test/auth/hub/callback?code=xyz&state=abc');

        $this->assertNotEmpty(Http::recorded());
        Http::recorded()->each(fn (array $call) => $this->assertSame(['AnysioWeb/1.0'], $call[0]->header('User-Agent')));
    }

    public function test_callback_rejects_a_wrong_state(): void
    {
        $this->withSession(['hub.oauth' => ['state' => 'abc', 'verifier' => 'v']])
            ->get('http://web.anysio.test/auth/hub/callback?code=xyz&state=other')
            ->assertForbidden();
        $this->assertGuest();
    }

    public function test_unverified_email_cannot_enter(): void
    {
        $this->fakeHub(['email_verified_at' => null]);

        $this->withSession(['hub.oauth' => ['state' => 'abc', 'verifier' => 'v']])
            ->get('http://web.anysio.test/auth/hub/callback?code=xyz&state=abc')
            ->assertForbidden()->assertSee('verify your email');
        $this->assertGuest();
    }

    public function test_account_without_web_plan_is_asked_for_a_package_code(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('http://web.anysio.test/')->assertRedirect(route('websites.create'));
        $this->get(route('websites.create'))->assertOk()->assertSee('Package code');
    }

    public function test_package_code_adds_a_website(): void
    {
        $user = User::factory()->create();
        Http::fake([
            'hub.anysio.test/oauth/token' => Http::response(['access_token' => 'server', 'expires_in' => 3600]),
            'hub.anysio.test/api/v1/accounts/*/subscriptions' => fn (Request $r) => Http::response(['subscription' => $this->hubSubscription($user->hub_user_id, $r['reference'])], 201),
        ]);

        $response = $this->actingAs($user)->post(route('websites.store'), ['name' => 'Sarah Guest House', 'code' => 'aw-abcd-efgh']);

        $site = $user->sites()->firstOrFail();
        $response->assertRedirect(route('sites.design', $site));
        $this->assertSame('Sarah Guest House', $site->name);
        $this->assertTrue($site->fresh()->isUsable());
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && ($r->data()['plan_code'] ?? null) === 'AW-ABCD-EFGH' && $r['reference'] === $site->id);
    }

    private function fakeHub(array $user = []): void
    {
        Http::fake([
            'hub.anysio.test/oauth/token' => Http::response(['access_token' => 'token', 'expires_in' => 3600]),
            'hub.anysio.test/api/v1/me' => Http::response([
                'user' => $user + [
                    'id' => self::HUB_USER, 'name' => 'Sarah Tan', 'email' => 'sarah@example.com', 'country' => 'MY',
                    'status' => 'active', 'email_verified_at' => now()->toIso8601String(), 'is_platform_admin' => false,
                ],
                'subscriptions' => [$this->hubSubscription(self::HUB_USER, '')],
            ]),
            'hub.anysio.test/api/v1/accounts/*/invoices' => Http::response(['invoices' => [], 'pay_to' => []]),
            'hub.anysio.test/api/v1/accounts/*/subscriptions/*' => fn (Request $r) => Http::response([
                'subscription' => ['id' => self::SUBSCRIPTION, 'label' => $r['label']] + $this->hubSubscription(self::HUB_USER, $r['reference']),
            ]),
        ]);
    }

    private function hubSubscription(string $hubUserId, string $reference): array
    {
        return [
            'id' => $reference === '' ? self::SUBSCRIPTION : strtolower((string) Str::ulid()),
            'product' => 'web', 'user_id' => $hubUserId, 'reference' => $reference, 'label' => null,
            'country' => 'MY', 'currency' => 'MYR', 'price' => 25000, 'status' => 'trialing',
            'trial_ends_at' => today()->addDays(30)->toDateString(), 'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(30)->toDateString(), 'plan' => ['name' => 'Website'],
            'updated_at' => now()->toIso8601String(),
        ];
    }
}
