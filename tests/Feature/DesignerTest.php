<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DesignerTest extends TestCase
{
    use RefreshDatabase;

    public function test_choosing_a_design_starts_from_its_sample_text(): void
    {
        $site = Site::factory()->onTrial()->create(['template' => null, 'content' => null]);

        $this->actingAs($site->user)->put(route('sites.design.update', $site), ['template' => 'sarah-guest-house'])
            ->assertRedirect(route('sites.edit', $site));

        $site->refresh();
        $this->assertSame('sarah-guest-house', $site->template);
        $this->assertNotEmpty($site->content['hero_title']);
        $this->get(route('sites.edit', $site))->assertOk()->assertSee('Replace it with your own');
    }

    public function test_saving_cleans_and_checks_content(): void
    {
        $site = Site::factory()->onTrial()->create();
        Http::fake();

        $this->actingAs($site->user)->from(route('sites.edit', $site))->put(route('sites.content.update', $site), [
            'name' => 'AGO Advocates LLP',
            'present' => ['hero_title', 'about_html', 'phones', 'hours', 'unknown'],
            'content' => [
                'hero_title' => '<script>alert(1)</script>Justice',
                'about_html' => "First <b>para</b>\n\nSecond para",
                'phones' => [['label' => 'Office', 'display' => '03-1234 5678', 'e164' => '+60 3-1234 5678', 'whatsapp' => '1']],
                'unknown' => 'dropped',
            ],
            'theme' => ['primary' => '#112233', 'accent' => '#ffcc00'],
        ])->assertRedirect(route('sites.edit', $site))->assertSessionHasNoErrors();

        $site->refresh();
        $this->assertSame('<script>alert(1)</script>Justice', $site->content['hero_title'], 'kept as text; layouts escape it');
        $this->assertSame('<p>First &lt;b&gt;para&lt;/b&gt;</p><p>Second para</p>', $site->content['about_html']);
        $this->assertSame('+60312345678', $site->content['phones'][0]['e164']);
        $this->assertTrue($site->content['phones'][0]['whatsapp']);
        $this->assertSame([], $site->content['hours'], 'an emptied list is saved empty');
        $this->assertArrayNotHasKey('unknown', $site->content);
        $this->assertSame(['primary' => '#112233', 'accent' => '#ffcc00'], $site->theme);

        $preview = $this->get(route('sites.preview', $site))->assertOk();
        $preview->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;Justice', false)->assertDontSee('<script>alert(1)', false);
        $preview->assertSee('/site-theme/112233-ffcc00.css', false);
        $this->assertStringContainsString("frame-ancestors 'self'", $preview->headers->get('Content-Security-Policy'));
    }

    public function test_live_preview_shows_unsaved_changes_without_saving_them(): void
    {
        $site = Site::factory()->onTrial()->create();
        $before = $site->content;

        $this->actingAs($site->user)->get(route('sites.edit', $site))->assertOk()
            ->assertSee('data-live-preview-url="'.route('sites.preview.live', $site).'"', false);

        $response = $this->put(route('sites.preview.live', $site), [
            'name' => 'Typing Now Sdn Bhd',
            'present' => ['hero_title', 'facebook'],
            'content' => ['hero_title' => '<b>Half typed</b>', 'facebook' => 'https://evil.example/page'],
            'theme' => ['primary' => '#112233', 'accent' => '#ffcc00'],
        ])->assertOk();

        $response->assertSee('Typing Now Sdn Bhd')->assertSee('&lt;b&gt;Half typed&lt;/b&gt;', false)
            ->assertSee('/site-theme/112233-ffcc00.css', false)
            ->assertDontSee('evil.example', false); // not valid yet: left out of the preview
        $this->assertStringContainsString("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));
        $this->assertSame($before, $site->refresh()->content, 'nothing is saved');
        $this->assertNull($site->theme);
    }

    public function test_live_preview_is_only_for_the_owner_while_the_website_can_be_changed(): void
    {
        $site = Site::factory()->onTrial()->create();
        $this->actingAs(User::factory()->create())->put(route('sites.preview.live', $site), ['name' => 'x'])->assertNotFound();

        $lapsed = Site::factory()->lapsed()->create();
        $this->actingAs($lapsed->user)->put(route('sites.preview.live', $lapsed), ['name' => 'x'])->assertForbidden();
        $this->get(route('sites.edit', $lapsed))->assertDontSee('data-live-preview', false);
    }

    public function test_bad_values_are_refused(): void
    {
        $site = Site::factory()->onTrial()->create();

        $this->actingAs($site->user)->put(route('sites.content.update', $site), [
            'name' => 'X',
            'content' => [
                'phones' => [['label' => 'Office', 'e164' => '12345']],
                'facebook' => 'https://evil.example/page',
                'emails' => ['not-an-email'],
            ],
        ])->assertSessionHasErrors(['phones.0.e164', 'facebook', 'emails.0']);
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
        $site = Site::factory()->onTrial()->create(['content' => []]);
        $this->actingAs($site->user);

        $this->post(route('sites.publish', $site))->assertSessionHasErrorsIn('address', 'subdomain');

        $site->update(['subdomain' => 'my-firm']);
        $this->post(route('sites.publish', $site))->assertSessionHasErrorsIn('publish', 'confirm_sample');
        $this->assertNull($site->fresh()->published);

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
}
