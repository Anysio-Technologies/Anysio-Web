<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Services\Sites\DnsLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\FakesHub;
use Tests\TestCase;

class OwnDomainAndSeoTest extends TestCase
{
    use FakesHub, RefreshDatabase;

    /** @var array<string, list<string>> */
    private array $txt = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(DnsLookup::class, new class($this->txt) extends DnsLookup
        {
            public function __construct(private array &$records) {}

            public function txt(string $name): array
            {
                return $this->records[$name] ?? [];
            }
        });
    }

    public function test_connecting_an_own_domain_needs_the_txt_record(): void
    {
        $site = Site::factory()->onTrial()->published('sarah')->create();
        $this->actingAs($site->user);

        $this->put(route('sites.domain.store', $site), ['host' => 'https://WWW.SarahGuestHouse.com/'])->assertSessionHasNoErrors();
        $domain = $site->domain()->sole();
        $this->assertSame('www.sarahguesthouse.com', $domain->host);
        $this->get(route('sites.edit', $site))->assertSee('_anysio.sarahguesthouse.com')->assertSee($domain->txtValue());

        // Not served, and no certificate, before the check.
        $this->get('http://www.sarahguesthouse.com/')->assertNotFound();
        $this->get('http://127.0.0.1/_tls/ask?domain=www.sarahguesthouse.com')->assertNotFound();

        $this->post(route('sites.domain.verify', $site))->assertSessionHasErrorsIn('domain', 'host');
        $this->assertFalse($domain->fresh()->isVerified());

        $this->txt['_anysio.sarahguesthouse.com'] = ['other', $domain->txtValue()];
        $this->fakeHubGoLive();
        $this->post(route('sites.domain.verify', $site))->assertSessionHasNoErrors();
        $this->assertTrue($domain->fresh()->isVerified());

        $this->get('http://www.sarahguesthouse.com/')->assertOk()
            ->assertSee('<link rel="canonical" href="https://www.sarahguesthouse.com/">', false)
            ->assertDontSee('noindex');
        $this->get('http://sarahguesthouse.com/')->assertRedirect('https://www.sarahguesthouse.com/');
        $this->get('http://sarah.anysio.test/')->assertStatus(301)->assertRedirect('https://www.sarahguesthouse.com/');
        $this->get('http://127.0.0.1/_tls/ask?domain=sarahguesthouse.com')->assertOk();
        $this->get('http://127.0.0.1/_tls/ask?domain=evil.example')->assertNotFound();
    }

    public function test_anysio_domains_and_taken_domains_are_refused(): void
    {
        $site = Site::factory()->onTrial()->create();
        $other = Site::factory()->onTrial()->create();
        $other->domain()->create(['host' => 'taken.com', 'verification_token' => 't']);
        $this->actingAs($site->user);

        foreach (['shop.anysio.test', 'anysio.com', 'hub.anysio.com', 'www.taken.com', 'localhost', 'not a domain', '1.2.3.4'] as $bad) {
            $this->put(route('sites.domain.store', $site), ['host' => $bad])->assertSessionHasErrorsIn('domain', 'host');
        }
        $this->assertNull($site->domain()->first());
    }

    public function test_only_the_owner_during_a_paid_period_can_connect_a_domain(): void
    {
        $lapsed = Site::factory()->lapsed()->create();
        $this->actingAs($lapsed->user)->put(route('sites.domain.store', $lapsed), ['host' => 'mine.com'])->assertForbidden();

        $site = Site::factory()->onTrial()->create();
        $this->put(route('sites.domain.store', $site), ['host' => 'mine.com'])->assertNotFound();
    }

    public function test_the_tls_question_is_only_answered_for_the_local_web_server(): void
    {
        $this->get('http://example.com/_tls/ask?domain=x.com', ['REMOTE_ADDR' => '8.8.8.8'])->assertForbidden();
        $this->call('GET', 'http://example.com/_tls/ask', ['domain' => 'x.com'], [], [], ['REMOTE_ADDR' => '8.8.8.8'])->assertForbidden();
    }

    public function test_published_websites_tell_google_where_they_live(): void
    {
        $site = Site::factory()->onTrial()->published('sarah')->create(['google_verification' => 'abcDEF123_-xyz']);

        $page = $this->get('http://sarah.anysio.test/')->assertOk();
        $page->assertSee('<link rel="canonical" href="http://sarah.anysio.test/">', false)
            ->assertSee('<meta name="google-site-verification" content="abcDEF123_-xyz">', false)
            ->assertSee('content="http://sarah.anysio.test/site-assets/ago-advocates/img/hero.svg"', false)
            ->assertDontSee('noindex');

        $this->get('http://sarah.anysio.test/robots.txt')->assertOk()->assertSee('Sitemap: http://sarah.anysio.test/sitemap.xml');
        $this->get('http://sarah.anysio.test/sitemap.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=utf-8')
            ->assertSee('<loc>http://sarah.anysio.test/</loc>', false);
    }

    public function test_unpublished_or_unpaid_websites_ask_google_to_stay_away(): void
    {
        Site::factory()->lapsed()->published('unpaid')->create();

        $this->get('http://unpaid.anysio.test/robots.txt')->assertSee('Disallow: /');
        $this->get('http://unpaid.anysio.test/sitemap.xml')->assertNotFound();
        $this->get('http://nobody.anysio.test/sitemap.xml')->assertNotFound();
    }

    public function test_previews_are_never_indexed(): void
    {
        $site = Site::factory()->onTrial()->create();

        $this->actingAs($site->user)->get(route('sites.preview', $site))->assertSee('noindex')->assertDontSee('rel="canonical"', false);
    }

    public function test_search_console_code_accepts_the_pasted_tag(): void
    {
        $site = Site::factory()->onTrial()->create();
        $this->actingAs($site->user);

        $this->put(route('sites.google.update', $site), ['google_verification' => '<meta name="google-site-verification" content="Tok3n_abcdefg" />'])->assertSessionHasNoErrors();
        $this->assertSame('Tok3n_abcdefg', $site->fresh()->google_verification);

        $this->put(route('sites.google.update', $site), ['google_verification' => '"><script>'])->assertSessionHasErrorsIn('google', 'google_verification');
        $this->assertSame('Tok3n_abcdefg', $site->fresh()->google_verification);
    }
}
