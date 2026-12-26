<?php

namespace Tests\Feature;

use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/** Live websites get their own address in cPanel, and nothing else is touched. */
class AddSiteAddressesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sites.public_domain' => 'anysio.com', 'sites.cpanel.document_root' => 'Anysio_Web/public']);
    }

    private function fakeCpanel(?string $refused = null): void
    {
        Process::fake(function ($process) use ($refused) {
            [, , $module, $function] = $process->command;
            if ($refused !== null && in_array("domain={$refused}", $process->command, true)) {
                return Process::result(json_encode(['result' => ['status' => 0, 'errors' => ['Refused.'], 'data' => null]]));
            }
            $data = $function === 'list_domains' ? ['main_domain' => 'anysio.com', 'sub_domains' => ['pms.anysio.com', '*.anysio.com', 'has-one.anysio.com']] : null;

            return Process::result(json_encode(['result' => ['status' => 1, 'errors' => null, 'data' => $data]]));
        });
    }

    private function assertAdded(string $name, int $times = 1): void
    {
        Process::assertRanTimes(fn ($p) => $p->command === ['uapi', '--output=json', 'SubDomain', 'addsubdomain',
            "domain={$name}", 'rootdomain=anysio.com', 'dir=Anysio_Web/public'], $times);
    }

    private function assertCertificatesRequested(int $times): void
    {
        Process::assertRanTimes(fn ($p) => $p->command === ['uapi', '--output=json', 'SSL', 'start_autossl_check'], $times);
    }

    public function test_only_live_websites_without_an_address_are_added(): void
    {
        Site::factory()->onTrial()->published('new-one')->create();
        Site::factory()->onTrial()->published('has-one')->create();
        Site::factory()->onTrial()->create(['subdomain' => 'draft-one']);
        Site::factory()->lapsed()->published('unpaid-one')->create();
        $this->fakeCpanel();

        $this->artisan('sites:add-addresses')->expectsOutput('Added new-one')->assertSuccessful();

        $this->assertAdded('new-one');
        $this->assertCertificatesRequested(1);
        Process::assertRanTimes(fn ($p) => $p->command[3] === 'addsubdomain', 1);
    }

    public function test_nothing_to_add_asks_for_no_certificates(): void
    {
        Site::factory()->onTrial()->published('has-one')->create();
        $this->fakeCpanel();

        $this->artisan('sites:add-addresses')->assertSuccessful();

        $this->assertCertificatesRequested(0);
    }

    public function test_a_refused_address_does_not_stop_the_others(): void
    {
        Site::factory()->onTrial()->published('bad-one')->create(['published_at' => now()->subHour()]);
        Site::factory()->onTrial()->published('good-one')->create();
        $this->fakeCpanel(refused: 'bad-one');

        $this->artisan('sites:add-addresses')->assertFailed();

        $this->assertAdded('good-one');
        $this->assertCertificatesRequested(1);
    }

    public function test_check_changes_nothing(): void
    {
        Site::factory()->onTrial()->published('new-one')->create();
        $this->fakeCpanel();

        $this->artisan('sites:add-addresses', ['--check' => true])->expectsOutput('Would add new-one')->assertSuccessful();

        $this->assertAdded('new-one', 0);
    }

    public function test_it_is_off_unless_the_server_uses_cpanel(): void
    {
        config(['sites.cpanel.document_root' => '']);
        Process::fake();

        $this->artisan('sites:add-addresses')->assertFailed();

        Process::assertNothingRan();
    }
}
