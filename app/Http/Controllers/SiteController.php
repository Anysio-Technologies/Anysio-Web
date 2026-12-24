<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSiteAddressRequest;
use App\Http\Requests\UpdateSiteContentRequest;
use App\Http\Requests\UpdateSiteDesignRequest;
use App\Models\Site;
use App\Services\Hub\HubClient;
use App\Services\Hub\HubException;
use App\Services\Sites\ContentSchema;
use App\Services\Sites\IconSet;
use App\Services\Sites\SamplePolicy;
use App\Services\Sites\SiteRenderer;
use App\Services\Sites\TemplateCatalog;
use App\Services\Sites\ThemeCss;
use App\Support\Csp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** The designer: pick a design, change text and colours, choose the address, publish. */
class SiteController extends Controller
{
    public function __construct(private readonly TemplateCatalog $templates) {}

    public function design(Site $site): View
    {
        return view('sites.design', [
            'site' => $site->load('subscription'),
            'templates' => $this->templates->all(),
            'categories' => TemplateCatalog::categories(),
        ]);
    }

    public function updateDesign(UpdateSiteDesignRequest $request, Site $site): RedirectResponse
    {
        $this->authorize('update', $site);
        $template = $this->templates->find($request->validated('template'));

        $first = $site->template === null;
        $site->template = $template->slug();
        if ($first) {
            // Start from the design's sample text so nothing is empty; the editor asks them to replace it.
            $site->content = $template->defaults();
        }
        $site->theme = null; // the new design's own colours
        $site->save();

        return redirect()->route('sites.edit', $site)->with('status', $first
            ? 'Design chosen. Replace the sample text with your own, then publish.'
            : 'Design changed. Your text was kept.');
    }

    public function edit(Site $site, IconSet $icons, SamplePolicy $samples): View|RedirectResponse
    {
        if (! $site->template) {
            return redirect()->route('sites.design', $site);
        }
        $template = $this->templates->find($site->template);

        return view('sites.edit', [
            'site' => $site->load(['subscription', 'domain']),
            'template' => $template,
            'content' => array_replace($template->defaults(), (array) $site->content),
            'theme' => array_replace($template->themeTokens(), (array) $site->theme),
            'icons' => $icons->names(),
            'sampleFields' => $samples->unchangedFields($template, (array) $site->content),
            'publicDomain' => config('sites.public_domain'),
            'dns' => config('sites.custom_domains'),
        ]);
    }

    public function updateContent(UpdateSiteContentRequest $request, Site $site, ContentSchema $schema, HubClient $hub): RedirectResponse
    {
        $this->authorize('update', $site);
        $template = $this->templates->find((string) $site->template);

        $site->content = array_replace((array) $site->content, $schema->clean($template->fields(), $this->contentInput($request)));
        $site->theme = $this->themeInput($request);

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

        return back()->with('status', 'Saved. Publish when you are ready for visitors to see it.');
    }

    public function updateAddress(UpdateSiteAddressRequest $request, Site $site): RedirectResponse
    {
        $this->authorize('update', $site);
        $site->update(['subdomain' => $request->validated('subdomain')]);

        return back()->with('tab', 'publish')->with('status', 'Your website address is now '.$site->publicUrl());
    }

    public function publish(Request $request, Site $site, SamplePolicy $samples): RedirectResponse
    {
        $this->authorize('update', $site);
        if (! $site->subdomain) {
            throw ValidationException::withMessages(['subdomain' => 'Choose your website address first.'])->errorBag('address');
        }
        $template = $this->templates->find((string) $site->template);
        $sample = $samples->unchangedFields($template, (array) $site->content);
        if ($sample !== [] && ! $request->boolean('confirm_sample')) {
            throw ValidationException::withMessages(['confirm_sample' => 'Some contact details are still the sample ones. Change them, or tick the box if they really are yours.'])->errorBag('publish');
        }

        $site->forceFill([
            'published' => [
                'name' => $site->name,
                'template' => $site->template,
                'content' => array_replace($template->defaults(), (array) $site->content),
                'theme' => (array) $site->theme,
            ],
            'published_at' => now(),
        ])->save();

        return back()->with('tab', 'publish')->with('status', 'Published. Visitors now see it at '.$site->publicUrl());
    }

    public function unpublish(Site $site): RedirectResponse
    {
        $this->authorize('view', $site);
        $site->forceFill(['published' => null, 'published_at' => null])->save();

        return back()->with('status', 'Your website is offline. Publish again at any time.');
    }

    /**
     * The preview of what is in the editor right now, before it is saved. The editor posts its form here
     * into the preview frame as the customer types. Nothing is stored; fields not valid yet keep their saved value.
     */
    public function livePreview(Request $request, Site $site, ContentSchema $schema, SiteRenderer $renderer): Response
    {
        $this->authorize('update', $site);
        abort_unless($site->template, 404);
        $template = $this->templates->find($site->template);

        $draft = $site->replicate();
        $draft->content = array_replace((array) $site->content, $schema->cleanValid($template->fields(), $this->contentInput($request)));
        $draft->theme = $this->themeInput($request);
        $name = trim((string) $request->input('name'));
        $draft->name = $name !== '' ? mb_substr($name, 0, 100) : $site->name;

        $nonce = Csp::nonce();

        return Csp::apply(response($renderer->draft($draft, $nonce)), $nonce, frameable: true)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store');
    }

    /** The content fields as the editor posted them. */
    private function contentInput(Request $request): array
    {
        $input = (array) $request->input('content', []);
        // A list emptied in the editor sends nothing at all: the form lists the fields it showed.
        foreach ((array) $request->input('present', []) as $key) {
            if (is_string($key) && ! array_key_exists($key, $input)) {
                $input[$key] = [];
            }
        }

        return $input;
    }

    /** @return array{primary?: string, accent?: string}|null */
    private function themeInput(Request $request): ?array
    {
        return array_filter([
            'primary' => ThemeCss::color($request->input('theme.primary')),
            'accent' => ThemeCss::color($request->input('theme.accent')),
        ]) ?: null;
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
