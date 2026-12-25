<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use App\Services\Sites\Builder\SitePages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Customers' own pictures: re-encoded on upload, private to the website, usable on the page. */
class SiteMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_an_upload_is_redrawn_as_a_smaller_webp_and_can_go_on_the_page(): void
    {
        $site = Site::factory()->onTrial()->create();

        $response = $this->actingAs($site->user)->post(route('sites.media.store', $site), [
            'file' => UploadedFile::fake()->image('Shop front.jpg', 3000, 1500),
        ], ['Accept' => 'application/json'])->assertCreated();

        $media = $site->media()->sole();
        $this->assertSame(['image/webp', 2000, 1000, 'Shop front'], [$media->mime, $media->width, $media->height, $media->original_name]);
        $this->assertSame('RIFF', substr(Storage::disk('local')->get($media->path), 0, 4));
        $response->assertJsonPath('media.ref', 'media:'.$media->id);

        $page = app(SitePages::class)->draft($site);
        $page['sections'][0]['props']['image'] = $media->ref();
        $this->putJson(route('sites.content.update', $site), ['name' => $site->name, 'page' => $page])->assertOk();
        $this->get(route('sites.preview', $site))->assertSee('src="/site-media/'.$media->id.'"', false);

        $this->get('http://anything.anysio.test/site-media/'.$media->id)->assertOk()
            ->assertHeader('Content-Type', 'image/webp')->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_a_logo_is_made_small(): void
    {
        $site = Site::factory()->onTrial()->create();

        $this->actingAs($site->user)->post(route('sites.media.store', $site), [
            'file' => UploadedFile::fake()->image('logo.png', 2400, 800), 'purpose' => 'logo',
        ], ['Accept' => 'application/json'])->assertCreated();

        $media = $site->media()->sole();
        $this->assertSame([600, 200], [$media->width, $media->height]);

        $this->post(route('sites.media.store', $site), ['file' => UploadedFile::fake()->image('a.png'), 'purpose' => 'script'], ['Accept' => 'application/json'])
            ->assertUnprocessable();
    }

    public function test_files_that_are_not_pictures_are_refused(): void
    {
        $site = Site::factory()->onTrial()->create();
        $this->actingAs($site->user);

        $this->post(route('sites.media.store', $site), ['file' => UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo 1;')], ['Accept' => 'application/json'])
            ->assertUnprocessable();
        $this->post(route('sites.media.store', $site), ['file' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->assertSame(0, $site->media()->count());
    }

    public function test_pictures_belong_to_one_website(): void
    {
        $site = Site::factory()->onTrial()->create();
        $other = Site::factory()->onTrial()->create();
        $this->actingAs($other->user)->post(route('sites.media.store', $other), ['file' => UploadedFile::fake()->image('a.png')], ['Accept' => 'application/json'])->assertCreated();
        $foreign = $other->media()->sole();

        $this->actingAs(User::factory()->create())->getJson(route('sites.media.index', $site))->assertNotFound();
        $this->actingAs($site->user)->deleteJson(route('sites.media.destroy', [$site, $foreign]))->assertNotFound();

        // Someone else's picture cannot be put on this website's page.
        $page = app(SitePages::class)->draft($site);
        $page['sections'][0]['props']['image'] = $foreign->ref();
        $this->putJson(route('sites.content.update', $site), ['name' => $site->name, 'page' => $page])
            ->assertUnprocessable()->assertJsonValidationErrors('page.sections.0.props.image');
    }

    public function test_a_picture_on_the_page_cannot_be_deleted_and_an_unused_one_can(): void
    {
        $site = Site::factory()->onTrial()->create();
        $this->actingAs($site->user);
        $this->post(route('sites.media.store', $site), ['file' => UploadedFile::fake()->image('a.png')], ['Accept' => 'application/json']);
        $media = $site->media()->sole();
        $page = app(SitePages::class)->draft($site);
        $page['settings']['logo'] = $media->ref();
        $this->putJson(route('sites.content.update', $site), ['name' => $site->name, 'page' => $page])->assertOk();

        $this->deleteJson(route('sites.media.destroy', [$site, $media]))->assertUnprocessable();

        $page['settings']['logo'] = '';
        $this->putJson(route('sites.content.update', $site), ['name' => $site->name, 'page' => $page])->assertOk();
        $this->deleteJson(route('sites.media.destroy', [$site, $media]))->assertOk();
        $this->assertSame(0, $site->media()->count());
        Storage::disk('local')->assertMissing($media->path);
    }

    public function test_pictures_are_not_served_after_the_free_month_until_paid(): void
    {
        $site = Site::factory()->onTrial()->create();
        $this->actingAs($site->user)->post(route('sites.media.store', $site), ['file' => UploadedFile::fake()->image('a.png')], ['Accept' => 'application/json']);
        $media = $site->media()->sole();
        $site->subscription->update(['status' => 'pending', 'end_date' => today()->subDay()]);

        $this->get('http://anything.anysio.test/site-media/'.$media->id)->assertNotFound();
        $this->post(route('sites.media.store', $site), ['file' => UploadedFile::fake()->image('b.png')], ['Accept' => 'application/json'])->assertForbidden();
    }
}
