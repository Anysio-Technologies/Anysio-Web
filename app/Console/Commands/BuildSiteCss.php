<?php

namespace App\Console\Commands;

use App\Services\Sites\TemplateCatalog;
use Illuminate\Console\Command;

/**
 * Builds each design's stylesheet: assets/css/site.css = resources/sites/css/base.css + the design's theme.css.
 * Run after changing either; --check fails when one is stale (CI).
 */
class BuildSiteCss extends Command
{
    protected $signature = 'sites:build-css {template?* : Only these designs} {--check : Only report stale files}';

    protected $description = 'Build the stylesheet of every website design';

    public function handle(TemplateCatalog $catalog): int
    {
        $base = (string) file_get_contents(config('sites.base_css_path'));
        $slugs = $this->argument('template') ?: array_map(fn ($t) => $t->slug(), $catalog->all());
        $stale = 0;

        foreach ($slugs as $slug) {
            $dir = $catalog->find($slug)->directory.'/assets/css';
            $theme = @file_get_contents($dir.'/theme.css');
            if ($theme === false) {
                $this->error("{$slug}: missing assets/css/theme.css");
                $stale++;

                continue;
            }
            $css = "/* Built by `php artisan sites:build-css`. Edit theme.css or resources/sites/css/base.css, not this file. */\n"
                .$base."\n/* ---------- Design theme (assets/css/theme.css) ---------- */\n".trim($theme)."\n";

            if ($this->option('check')) {
                if (@file_get_contents($dir.'/site.css') !== $css) {
                    $this->error("{$slug}: site.css is out of date. Run php artisan sites:build-css");
                    $stale++;
                }

                continue;
            }
            file_put_contents($dir.'/site.css', $css);
        }

        if (! $this->option('check')) {
            $this->info('Built '.count($slugs).' stylesheet(s).');
        }

        return $stale > 0 ? self::FAILURE : self::SUCCESS;
    }
}
