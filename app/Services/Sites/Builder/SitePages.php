<?php

namespace App\Services\Sites\Builder;

use App\Models\Site;
use App\Services\Sites\TemplateCatalog;

/**
 * A website's document (PageSchema shape), draft or published. Websites saved before the page builder
 * stored flat fields in sites.content and colours in sites.theme; they are converted when read, so no data
 * needs migrating and the old columns are only read, never written.
 */
class SitePages
{
    public function __construct(private readonly TemplateCatalog $templates, private readonly DesignPreset $presets) {}

    public function draft(Site $site): array
    {
        if (is_array($site->page) && ($site->page['v'] ?? null) === PageSchema::VERSION) {
            return $site->page;
        }

        return $this->presets->build($this->templates->find((string) $site->template), (array) $site->content, (array) $site->theme);
    }

    /** @return array{name: string, template: string, page: array}|null */
    public function published(Site $site): ?array
    {
        $published = $site->published;
        if (! is_array($published)) {
            return null;
        }
        if (! isset($published['page'])) {
            $published['page'] = $this->presets->build(
                $this->templates->find((string) $published['template']), (array) ($published['content'] ?? []), (array) ($published['theme'] ?? [])
            );
        }

        return ['name' => (string) $published['name'], 'template' => (string) $published['template'], 'page' => (array) $published['page']];
    }

    /** What publishing stores: a copy that later edits never change. */
    public function snapshot(Site $site): array
    {
        return ['name' => $site->name, 'template' => (string) $site->template, 'page' => $this->draft($site)];
    }

    public function hasUnpublishedChanges(Site $site): bool
    {
        $published = $this->published($site);

        return $published === null || $published != $this->snapshot($site);
    }
}
