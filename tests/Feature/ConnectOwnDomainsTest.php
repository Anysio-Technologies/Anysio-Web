<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\SiteDomain;
use App\Services\Sites\DnsLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Tests\Concerns\FakesHub;
use Tests\TestCase;

/** On cPanel an own domain is added, gets its certificate, and only then becomes the website's address. */
class ConnectOwnDomainsTest extends TestCase
{
    use FakesHub, RefreshDatabase;

    /** @var array<string, list<string>> */
    private array $dns = [];

    /** @var list<string> */
    private array $addonDomains = [];

    private ?string $refusal = null;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sites.cpanel.document_root' => 'Anysio_Web/public', 'sites.custom_domains.server_ip' => '192.0.2.10']);
        $this->app->instance(DnsLookup::class, new class($this->dns) extends DnsLookup
        {
            public function __construct(private array &$records) {}

            public function txt(string $name): array
            {
                return $this->records[$name] ?? [];
            }

            public function a(string $name): array
            {
                return $this->records[$name] ?? [];
            }
        });
        Process::fake(function ($process) {
            [$program, , , $function] = $process->command;
            if ($program === 'cpapi2') {
                if ($this->refusal === null) {
                    $this->addonDomains[] = substr($process->command[4], strlen('newdomain='));
                }

                return Process::result(json_encode(['cpanelresult' => ['data' => [['result' => $this->refusal === null ? 1 : 0, 'reason' => $this->refusal ?? 'Parked.']]]]));
            }

            return Process::result(json_encode(['result' => ['status' => 1, 'errors' => null,
                'data' => $function === 'list_domains' ? ['sub_domains' => [], 'addon_domains' => $this->addonDomains] : null]]));
        });
    }

    private function verifiedDomain(string $name = 'sarah', string $host = 'www.sarahguesthouse.com'): SiteDomain
    {
        $site = Site::factory()->onTrial()->published($name)->create();
        $domain = $site->domain()->create(['host' => $host, 'verification_token' => $name]);
        $domain->forceFill(['verified_at' => now()])->save();

        return $domain;
    }

    private function assertDomainsAdded(int $times): void
    {
        Process::assertRanTimes(fn ($p) => $p->command[0] === 'cpapi2', $times);
    }

    public function test_the_anysio_address_stays_until_the_own_domain_opens_over_https(): void
    {
        $site = Site::factory()->onTrial()->published('sarah')->create();
        $domain = $site->domain()->create(['host' => 'www.sarahguesthouse.com', 'verification_token' => 'abc']);
        $this->dns['_anysio.sarahguesthouse.com'] = [$domain->txtValue()];
        $certificate = false;
        $this->fakeHubGoLive([], ['https://www.sarahguesthouse.com/_domain/check' => function () use (&$certificate, $domain) {
            return $certificate ? Http::response($domain->id) : Http::failedConnection('SSL certificate problem');
        }]);

        $this->actingAs($site->user)->post(route('sites.domain.verify', $site))->assertSessionHasNoErrors();
        $this->get(route('sites.edit', $site))->assertSee('Setting up')->assertSee('your website stays at sarah.anysio.test', false);
        $this->get('http://sarah.anysio.test/')->assertOk()->assertSee('<link rel="canonical" href="http://sarah.anysio.test/">', false);

        // Not pointing here yet: nothing is added.
        $this->artisan('sites:connect-domains')->assertSuccessful();
        $this->assertDomainsAdded(0);

        $this->dns['www.sarahguesthouse.com'] = ['192.0.2.10'];
        $this->artisan('sites:connect-domains')->expectsOutput('Added sarahguesthouse.com')->assertSuccessful();
        Process::assertRan(fn ($p) => $p->command === ['cpapi2', '--output=json', 'AddonDomain', 'addaddondomain', 'newdomain=sarahguesthouse.com',
            'subdomain=d-'.strtolower($domain->id), 'dir=Anysio_Web/public', 'ftp_is_optional=1']);
        Process::assertRan(fn ($p) => $p->command[3] === 'start_autossl_check');

        // No certificate yet.
        $this->artisan('sites:connect-domains')->assertSuccessful();
        $this->assertDomainsAdded(1);
        $this->get('http://sarah.anysio.test/')->assertOk();

        $certificate = true;
        $this->artisan('sites:connect-domains')->expectsOutput('www.sarahguesthouse.com is ready')->assertSuccessful();
        $this->get('http://sarah.anysio.test/')->assertRedirect('https://www.sarahguesthouse.com/');
        $this->get('http://sarahguesthouse.com/')->assertRedirect('https://www.sarahguesthouse.com/');
        $this->get(route('sites.edit', $site))->assertSee('Connected');
    }

    public function test_only_verified_domains_answer_the_check(): void
    {
        $domain = $this->verifiedDomain();

        $this->get('http://www.sarahguesthouse.com/_domain/check')->assertOk()->assertContent($domain->id);
        $this->get('http://other.example/_domain/check')->assertNotFound();
    }

    public function test_a_page_that_is_not_ours_does_not_count_as_ready(): void
    {
        $domain = $this->verifiedDomain();
        $this->dns[$domain->host] = ['192.0.2.10'];
        $this->addonDomains = ['sarahguesthouse.com'];
        Http::fake(['*' => Http::response('<html>Default page</html>')]);

        $this->artisan('sites:connect-domains')->assertSuccessful();

        $this->assertFalse($domain->fresh()->isReady());
    }

    public function test_a_refused_domain_does_not_stop_the_others(): void
    {
        $refused = $this->verifiedDomain('one', 'one.com');
        $ready = $this->verifiedDomain('two', 'two.com');
        $this->dns = ['one.com' => ['192.0.2.10'], 'two.com' => ['192.0.2.10']];
        $this->addonDomains = ['two.com'];
        $this->refusal = 'You have reached the limit.';
        Http::fake(['https://two.com/*' => Http::response($ready->id)]);

        $this->artisan('sites:connect-domains')->expectsOutputToContain('You have reached the limit.')->assertFailed();

        $this->assertFalse($refused->fresh()->isReady());
        $this->assertTrue($ready->fresh()->isReady());
    }

    public function test_check_changes_nothing(): void
    {
        $domain = $this->verifiedDomain();
        $this->dns[$domain->host] = ['192.0.2.10'];

        $this->artisan('sites:connect-domains', ['--check' => true])
            ->expectsOutput('www.sarahguesthouse.com: would be added to cPanel')->assertSuccessful();

        $this->assertDomainsAdded(0);
    }

    public function test_unpaid_websites_get_no_domain(): void
    {
        $site = Site::factory()->lapsed()->published('late')->create();
        $site->domain()->create(['host' => 'late.com', 'verification_token' => 't'])->forceFill(['verified_at' => now()])->save();
        $this->dns['late.com'] = ['192.0.2.10'];

        $this->artisan('sites:connect-domains')->assertSuccessful();

        Process::assertNothingRan();
    }
}
