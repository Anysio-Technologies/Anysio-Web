<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use App\Services\Sites\Builder\SitePages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\FakesHub;
use Tests\TestCase;

class DesignerTest extends TestCase
{
    use FakesHub, RefreshDatabase;

    public function test_choosing_a_design_starts_from_its_sections_and_sample_text(): void
    {
        $site = Site::factory()->onTrial()->create(['template' => null]);

        $this->actingAs($site->user)->put(route('sites.design.update', $site), ['template' => 'sarah-guest-house'])
            ->assertRedirect(route('sites.edit', $site));

        $site->refresh();
        $this->assertSame('sarah-guest-house', $site->template);
        $this->assertSame(['hero', 'highlights', 'about', 'cards', 'cta', 'contact'], array_column($site->page['sections'], 'type'));
        $this->assertNotEmpty($site->page['sections'][0]['props']['title']);
        $this->get(route('sites.edit', $site))->assertOk()->assertSee('builder-config', false)->assertSee('This design starts with a sample');
    }

    public function test_changing_design_keeps_the_customers_sections_and_text(): void
    {
        $site = Site::factory()->onTrial()->create(['template' => 'sarah-guest-house']);
        $page = $this->page($site);
        $page['sections'][0]['props']['title'] = 'My own headline';
        $site->update(['page' => $page]);

        $this->actingAs($site->user)->put(route('sites.design.update', $site), ['template' => 'ansells-thatchwalk-cottages'])->assertRedirect();

        $site->refresh();
        $this->assertSame('My own headline', $site->page['sections'][0]['props']['title']);
        $this->assertSame('bold', $site->page['theme']['style'], 'the new design\'s look');
        $this->assertSame('banner', $site->page['sections'][0]['variant']);
    }

    public function test_saving_reorders_sections_changes_layouts_and_cleans_content(): void
    {
        $site = Site::factory()->onTrial()->create();
        Http::fake();
        $page = $this->page($site);
        $page['sections'] = array_reverse($page['sections']);
        $page['sections'][0]['variant'] = 'cards';
        $page['sections'][0]['bg'] = 'dark';
        $page['sections'][] = ['id' => 'faq', 'type' => 'faq', 'variant' => 'two-column', 'bg' => 'soft', 'align' => 'center', 'menu' => 'Questions',
            'props' => ['title' => '<script>alert(1)</script>FAQ', 'items' => [['question' => 'Parking?', 'answer' => 'Yes']]]];
        $page['sections'][] = ['id' => 'x', 'type' => 'php-include', 'props' => []];
        $page['sections'][] = ['type' => 'text', 'variant' => 'nope', 'bg' => 'url(evil)', 'props' => ['body' => "First <b>para</b>\n\nSecond para", 'evil' => 'dropped']];
        $page['settings']['phones'] = [['label' => 'Office', 'display' => '03-1234 5678', 'e164' => '+60 3-1234 5678', 'whatsapp' => '1']];
        $page['theme'] = ['style' => 'elegant', 'header' => 'dark', 'logo_at' => 'right', 'menu_at' => 'below', 'logo_size' => 'xl', 'brand_text' => 'none', 'header_button' => 'hide', 'corners' => 'square', 'font' => 'slab', 'primary' => '#112233', 'accent' => '#FFCC00'];

        $this->actingAs($site->user)->putJson(route('sites.content.update', $site), ['name' => 'AGO Advocates LLP', 'page' => $page])
            ->assertOk()->assertJson(['saved' => true]);

        $saved = $site->refresh()->page;
        $types = array_column($saved['sections'], 'type');
        $this->assertSame('contact', $types[0]);
        $this->assertNotContains('php-include', $types, 'unknown section types are dropped');
        $this->assertSame(['cards', 'dark'], [$saved['sections'][0]['variant'], $saved['sections'][0]['bg']]);
        $faq = collect($saved['sections'])->firstWhere('id', 'faq');
        $this->assertSame(['two-column', 'center', 'Questions'], [$faq['variant'], $faq['align'], $faq['menu']]);
        $this->assertSame('<script>alert(1)</script>FAQ', $faq['props']['title'], 'kept as text; the renderer escapes it');
        $text = collect($saved['sections'])->firstWhere('type', 'text');
        $this->assertSame(['narrow', 'plain'], [$text['variant'], $text['bg']], 'unknown layouts fall back');
        $this->assertSame('<p>First &lt;b&gt;para&lt;/b&gt;</p><p>Second para</p>', $text['props']['body']);
        $this->assertArrayNotHasKey('evil', $text['props']);
        $this->assertMatchesRegularExpression('/^s[a-z0-9]{7}$/', $text['id'], 'a section without an id gets one');
        $this->assertSame('+60312345678', $saved['settings']['phones'][0]['e164']);
        $this->assertSame(['style' => 'elegant', 'font' => 'slab', 'header' => 'dark', 'logo_at' => 'right', 'menu_at' => 'below', 'logo_size' => 'xl', 'brand_text' => 'none', 'header_button' => 'hide', 'corners' => 'square', 'primary' => '#112233', 'accent' => '#ffcc00'], $saved['theme']);
        $this->assertSame('AGO Advocates LLP', $site->name);

        $preview = $this->get(route('sites.preview', $site))->assertOk();
        $preview->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;FAQ', false)->assertDontSee('<script>alert(1)', false)
            ->assertSee('style-elegant header-dark logo-right menu-below logo-size-xl brand-none header-button-hide corners-square font-slab', false)
            ->assertSee('/site-theme/112233-ffcc00.css', false)
            ->assertSee('href="#faq">Questions</a>', false);
        $this->assertStringContainsString("frame-ancestors 'self'", $preview->headers->get('Content-Security-Policy'));
    }

    public function test_live_preview_shows_unsaved_changes_without_saving_them(): void
    {
        $site = Site::factory()->onTrial()->create();
        $page = $this->page($site);
        $page['sections'][0]['props']['title'] = '<b>Half typed</b>';
        $page['sections'][0]['props']['primary'] = ['label' => 'Go', 'to' => 'javascript:alert(1)'];
        $page['settings']['facebook'] = 'https://evil.example/page';

        $this->actingAs($site->user)->get(route('sites.edit', $site))->assertOk()
            ->assertSee('data-live-preview-url="'.route('sites.preview.live', $site).'"', false);

        $response = $this->put(route('sites.preview.live', $site), ['name' => 'Typing Now Sdn Bhd', 'page' => json_encode($page)])->assertOk();

        $response->assertSee('Typing Now Sdn Bhd')->assertSee('&lt;b&gt;Half typed&lt;/b&gt;', false)
            ->assertDontSee('evil.example', false) // not valid yet: left out of the preview
            ->assertDontSee('javascript:', false);
        $this->assertStringContainsString("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));
        $this->assertNull($site->refresh()->page, 'nothing is saved');
    }

    public function test_live_preview_is_only_for_the_owner_while_the_website_can_be_changed(): void
    {
        $site = Site::factory()->onTrial()->create();
        $this->actingAs(User::factory()->create())->put(route('sites.preview.live', $site), ['name' => 'x'])->assertNotFound();

        $lapsed = Site::factory()->lapsed()->create();
        $this->actingAs($lapsed->user)->put(route('sites.preview.live', $lapsed), ['name' => 'x'])->assertForbidden();
        $this->get(route('sites.edit', $lapsed))->assertDontSee('data-live-preview', false);
    }

    public function test_bad_values_are_refused_with_their_place_on_the_page(): void
    {
        $site = Site::factory()->onTrial()->create();
        $page = $this->page($site);
        $page['settings']['phones'] = [['label' => 'Office', 'e164' => '12345']];
        $page['settings']['facebook'] = 'https://evil.example/page';
        $page['settings']['emails'] = ['not-an-email'];
        $page['sections'][0]['props']['image'] = 'media:01jg0000000000000000000000'; // not this website's picture
        $page['sections'][0]['props']['secondary'] = ['label' => 'Somewhere', 'to' => 'ftp://example.com'];

        $this->actingAs($site->user)->putJson(route('sites.content.update', $site), ['name' => 'X', 'page' => $page])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'page.settings.phones.0.e164', 'page.settings.facebook', 'page.settings.emails.0',
                'page.sections.0.props.image', 'page.sections.0.props.secondary.to',
            ]);
        $this->assertNull($site->refresh()->page);
    }

    public function test_choosing_the_address(): void
    {
        $site = Site::factory()->onTrial()->create();
        Site::factory()->create(['subdomain' => 'taken-name']);
        $this->actingAs($site->user);

        foreach (['ab', 'Bad_Name', '-start', 'www', 'admin', 'taken-name', 'xn--abc'] as $bad) {
            $this->put(route('sites.address.update', $site), ['subdomain' => $bad])->assertSessionHasErrorsIn('address', 'subdomain');
        }

        $this->put(route('sites.address.update', $site), ['subdomain' => 'Ago-Advocates'])->assertSessionHasNoErrors();
        $this->assertSame('ago-advocates', $site->fresh()->subdomain);
        $this->assertSame('http://ago-advocates.anysio.test', $site->fresh()->publicUrl());
    }

    public function test_publishing_needs_an_address_and_confirmation_of_sample_contacts(): void
    {
        $site = Site::factory()->onTrial()->create();
        $this->actingAs($site->user);

        $this->post(route('sites.publish', $site))->assertSessionHasErrorsIn('address', 'subdomain');

        $site->update(['subdomain' => 'my-firm']);
        $this->post(route('sites.publish', $site))->assertSessionHasErrorsIn('publish', 'confirm_sample');
        $this->assertNull($site->fresh()->published);

        $this->fakeHubGoLive();
        $this->post(route('sites.publish', $site), ['confirm_sample' => '1'])->assertSessionHasNoErrors();
        $site->refresh();
        $this->assertTrue($site->isPublished());
        $this->assertSame($site->name, $site->published['name']);

        $this->delete(route('sites.unpublish', $site));
        $this->assertFalse($site->fresh()->isPublished());
    }

    public function test_nobody_else_can_open_a_website(): void
    {
        $site = Site::factory()->onTrial()->create();

        $this->actingAs(User::factory()->create());
        $this->get(route('sites.edit', $site))->assertNotFound();
        $this->get(route('sites.preview', $site))->assertNotFound();
        $this->put(route('sites.address.update', $site), ['subdomain' => 'stolen'])->assertNotFound();
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get('http://web.anysio.test/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Sign in with Anysio');
    }

    private function page(Site $site): array
    {
        return app(SitePages::class)->draft($site);
    }
}
