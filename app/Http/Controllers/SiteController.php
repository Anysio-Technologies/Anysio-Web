<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSiteAddressRequest;
use App\Http\Requests\UpdateSiteContentRequest;
use App\Http\Requests\UpdateSiteDesignRequest;
use App\Models\Site;
use App\Services\Hub\HubClient;
use App\Services\Hub\HubException;
use App\Services\Sites\Builder\DesignPreset;
use App\Services\Sites\Builder\EditorPayload;
use App\Services\Sites\Builder\PageSchema;
use App\Services\Sites\Builder\SitePages;
use App\Services\Sites\FreeMonthGuard;
use App\Services\Sites\IconSet;
use App\Services\Sites\SamplePolicy;
use App\Services\Sites\SiteRenderer;
use App\Services\Sites\TemplateCatalog;
use App\Support\Csp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** The designer: pick a design, build the page from sections, choose the address, publish. */
class SiteController extends Controller
{
    public function __construct(private readonly TemplateCatalog $templates, private readonly SitePages $pages) {}

    public function design(Site $site): View
    {
        return view('sites.design', [
            'site' => $site->load('subscription'),
            'templates' => $this->templates->all(),
            'categories' => TemplateCatalog::categories(),
            'styles' => PageSchema::STYLES,
            'headers' => PageSchema::HEADERS,
        ]);
    }

    public function updateDesign(UpdateSiteDesignRequest $request, Site $site, DesignPreset $presets): RedirectResponse
    {
        $this->authorize('update', $site);
        $template = $this->templates->find($request->validated('template'));
        $preset = $presets->build($template);

        $first = $site->template === null;
        if ($first) {
            // Start from the design's sample text so nothing is empty; the editor asks them to replace it.
            $site->page = $preset;
        } else {
            $site->page = $this->applyLook($this->pages->draft($site), $preset);
        }
        $site->template = $template->slug();
        $site->save();

        return redirect()->route('sites.edit', $site)->with('status', $first
            ? 'Design chosen. Replace the sample text with your own, then publish.'
            : 'New look applied. Your sections, text and pictures were kept.');
    }

    public function edit(Site $site, IconSet $icons, SamplePolicy $samples, SiteRenderer $renderer): View|RedirectResponse
    {
        if (! $site->template) {
            return redirect()->route('sites.design', $site);
        }
        $template = $this->templates->find($site->template);
        $page = $this->pages->draft($site);

        return view('sites.edit', [
            'site' => $site->load(['subscription', 'domain']),
            'template' => $template,
            'builder' => [
                'name' => $site->name,
                'page' => EditorPayload::document($page),
                'library' => EditorPayload::library(),
                'icons' => $icons->names(),
                'colours' => $template->themeTokens(),
                'media' => $site->media()->latest()->get()->map->toEditor(),
                'designAssets' => array_values(array_filter(['img/hero.svg'], $template->hasAsset(...))),
                'assetBase' => '/site-assets/'.$template->slug().'/',
                'canEdit' => Gate::allows('update', $site),
                'urls' => [
                    'save' => route('sites.content.update', $site),
                    'preview' => route('sites.preview.live', $site),
                    'media' => route('sites.media.index', $site),
                    'upload' => route('sites.media.store', $site),
                ],
            ],
            'iconSprite' => $renderer->capture(config('sites.partials_path').'/icons.php', []),
            'sampleFields' => $samples->unchangedFields($template, (array) ($page['settings'] ?? [])),
            'hasUnpublishedChanges' => $this->pages->hasUnpublishedChanges($site),
            'publicDomain' => config('sites.public_domain'),
            'dns' => config('sites.custom_domains'),
        ]);
    }

    /** Saves the editor's draft (sent as JSON). Visitors see nothing until the customer publishes. */
    public function updateContent(UpdateSiteContentRequest $request, Site $site, PageSchema $schema, HubClient $hub): JsonResponse
    {
        $this->authorize('update', $site);
        $template = $this->templates->find((string) $site->template);

        $site->page = $schema->clean($request->page(), $template, $site);
        $renamed = $site->name !== $request->validated('name');
        $site->name = $request->validated('name');
        $site->save();

        if ($renamed && $site->subscription) {
            try {
                // So the invoice on Hub says which website it is for.
                $hub->updateSubscription($site->user->hub_user_id, $site->subscription->id, ['label' => $site->name]);
            } catch (HubException $e) {
                report($e);
            }
        }

        return response()->json([
            'saved' => true,
            'page' => EditorPayload::document($site->page),
            'has_unpublished_changes' => $this->pages->hasUnpublishedChanges($site),
            'sample_fields' => app(SamplePolicy::class)->unchangedFields($template, (array) $site->page['settings']),
        ]);
    }

    public function updateAddress(UpdateSiteAddressRequest $request, Site $site, FreeMonthGuard $freeMonth): RedirectResponse
    {
        $this->authorize('update', $site);
        $site->fill(['subdomain' => $request->validated('subdomain')]);
        if ($site->isPublished()) {
            // The new address is live at once.
            $freeMonth->check($site, (array) ($this->pages->published($site)['page']['settings'] ?? []), $site->publicHosts());
        }
        $site->save();

        return back()->with('tab', 'publish')->with('status', 'Your website address is now '.$site->publicUrl());
    }

    public function publish(Request $request, Site $site, SamplePolicy $samples, FreeMonthGuard $freeMonth): RedirectResponse
    {
        $this->authorize('publish', $site);
        if (! $site->subdomain) {
            throw ValidationException::withMessages(['subdomain' => 'Choose your website address first.'])->errorBag('address');
        }
        $template = $this->templates->find((string) $site->template);
        $settings = (array) ($this->pages->draft($site)['settings'] ?? []);
        $sample = $samples->unchangedFields($template, $settings);
        if ($sample !== [] && ! $request->boolean('confirm_sample')) {
            throw ValidationException::withMessages(['confirm_sample' => 'Some contact details are still the sample ones. Change them, or tick the box if they really are yours.'])->errorBag('publish');
        }

        $freeMonth->check($site, $settings, $site->publicHosts());

        $site->forceFill(['published' => $this->pages->snapshot($site), 'published_at' => now()])->save();

        return back()->with('tab', 'publish')->with('status', 'Published. Visitors now see it at '.$site->publicUrl());
    }

    public function unpublish(Site $site): RedirectResponse
    {
        $this->authorize('view', $site);
        $site->forceFill(['published' => null, 'published_at' => null])->save();

        return back()->with('status', 'Your website is offline. Publish again at any time.');
    }

    /**
     * The preview of what is in the editor right now, before it is saved. The editor posts its document here
     * as the customer works. Nothing is stored; fields that are not valid yet keep their last good value.
     */
    public function livePreview(Request $request, Site $site, PageSchema $schema, SiteRenderer $renderer): Response
    {
        $this->authorize('update', $site);
        abort_unless($site->template, 404);
        $template = $this->templates->find($site->template);

        $doc = json_decode((string) $request->input('page'), true);
        $page = $schema->clean(is_array($doc) ? $doc : [], $template, $site, lenient: true);
        $name = trim((string) $request->input('name'));

        $nonce = Csp::nonce();

        return Csp::apply(response($renderer->draft($site, $nonce, $page, $name !== '' ? mb_substr($name, 0, 100) : null)), $nonce, frameable: true)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store');
    }

    /** A new design's look on the customer's own page: style, header and colours, and each block type's layout. */
    private function applyLook(array $page, array $preset): array
    {
        $page['theme'] = $preset['theme'];
        $layouts = [];
        foreach ($preset['sections'] as $s) {
            $layouts[$s['type']] ??= ['variant' => $s['variant'], 'bg' => $s['bg'], 'align' => $s['align']];
        }
        foreach ($page['sections'] as $i => $s) {
            if (isset($layouts[$s['type']])) {
                $page['sections'][$i] = array_replace($s, $layouts[$s['type']]);
            }
        }

        return $page;
    }

    /** The editor's live preview (unpublished changes). Same strict security headers as the public site. */
    public function preview(Site $site, SiteRenderer $renderer): Response
    {
        abort_unless($site->template, 404);
        $nonce = Csp::nonce();

        return Csp::apply(response($renderer->draft($site, $nonce)), $nonce, frameable: true)
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
