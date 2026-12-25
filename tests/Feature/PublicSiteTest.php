<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Services\Sites\Builder\SitePages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_published_website_shows_at_its_address(): void
    {
        $site = Site::factory()->onTrial()->published('ago')->create(['name' => 'AGO <b>Advocates</b>']);

        $response = $this->get('http://ago.anysio.test/');

        $response->assertOk()->assertSee('AGO &lt;b&gt;Advocates&lt;/b&gt;', false)->assertSee('/site-assets/ago-advocates/css/site.css', false);
        $this->assertStringContainsString("default-src 'none'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
        $this->assertEmpty($response->headers->getCookies(), 'customer websites never get or set portal cookies');
        $response->assertDontSee('Demo prepared by Anysio');
    }

    public function test_visitors_see_the_published_copy_not_the_draft(): void
    {
        $site = Site::factory()->onTrial()->published('draft-check')->create();
        $page = app(SitePages::class)->draft($site);
        $page['sections'][0]['props']['title'] = 'Unpublished headline';
        $site->update(['page' => $page]);
        $this->get('http://draft-check.anysio.test/')->assertOk()->assertSee('We fight fiercely'); // published copy, from before the page builder

        $this->get('http://draft-check.anysio.test/')->assertOk()->assertDontSee('Unpublished headline');
    }

    public function test_after_the_free_month_the_website_is_off_until_paid(): void
    {
        Site::factory()->lapsed()->published('unpaid')->create(['name' => 'Unpaid Shop']);

        $this->get('http://unpaid.anysio.test/')->assertStatus(503)->assertSee('Unpaid Shop is temporarily unavailable');
    }

    public function test_unknown_and_unpublished_addresses(): void
    {
        Site::factory()->onTrial()->create(['subdomain' => 'not-yet']);

        $this->get('http://nobody.anysio.test/')->assertNotFound()->assertSee('There is no website here yet');
        $this->get('http://not-yet.anysio.test/')->assertNotFound();
    }

    public function test_portal_pages_do_not_answer_on_website_addresses(): void
    {
        Site::factory()->onTrial()->published('shop')->create();

        $this->get('http://shop.anysio.test/login')->assertNotFound();
        $this->get('http://shop.anysio.test/sites/x/edit')->assertNotFound();
    }

    public function test_design_files_and_colours(): void
    {
        $this->get('http://shop.anysio.test/site-assets/ago-advocates/css/site.css')->assertOk()->assertHeader('Content-Type', 'text/css; charset=utf-8');
        $this->get('http://shop.anysio.test/site-assets/ago-advocates/img/hero.svg')->assertOk();
        $this->get('http://shop.anysio.test/site-assets/ago-advocates/site.json')->assertNotFound();
        $this->get('http://shop.anysio.test/site-assets/ago-advocates/index.php')->assertNotFound();
        $this->get('http://shop.anysio.test/site-assets/ago-advocates/css/..%2F..%2Fsite.json')->assertNotFound();

        $this->get('http://shop.anysio.test/site-theme/112233-FFCC00.css')->assertOk()
            ->assertSee('--c-primary: #112233;', false)->assertSee('--c-on-accent: #111111;', false);
    }

    public function test_demo_pages_show_the_demo_bar(): void
    {
        $this->get('http://web.anysio.test/demo/ago-advocates')->assertOk()
            ->assertSee('Demo prepared by Anysio')->assertSee('https://hub.anysio.test/register/web', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('http://web.anysio.test/demo/nope')->assertNotFound();
    }
}
