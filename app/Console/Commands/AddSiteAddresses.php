<?php

namespace App\Console\Commands;

use App\Models\Site;
use App\Services\Sites\CpanelAddresses;
use Illuminate\Console\Command;
use RuntimeException;

/** Gives live websites their own address in cPanel, so they get HTTPS without a wildcard certificate. */
class AddSiteAddresses extends Command
{
    /** Per run. The rest follow in the next runs. */
    private const LIMIT = 20;

    protected $signature = 'sites:add-addresses {--check : Only show what would be added}';

    protected $description = 'Add the addresses of live websites to cPanel, with a free HTTPS certificate';

    public function handle(CpanelAddresses $cpanel): int
    {
        if (config('sites.cpanel.document_root') === '') {
            $this->error('WEB_CPANEL_DOCUMENT_ROOT is not set, so addresses are not managed in cPanel.');

            return self::FAILURE;
        }

        $missing = Site::query()->standing('live')->whereNotIn('subdomain', $cpanel->names())
            ->orderBy('published_at')->limit(self::LIMIT)->pluck('subdomain');
        $added = 0;
        $failed = 0;
        foreach ($missing as $name) {
            if ($this->option('check')) {
                $this->line("Would add {$name}");

                continue;
            }
            try {
                $cpanel->add($name);
                $added++;
                $this->info("Added {$name}");
            } catch (RuntimeException $e) {
                // One bad address must not stop the others.
                report($e);
                $failed++;
                $this->error("{$name}: {$e->getMessage()}");
            }
        }
        if ($added > 0) {
            $cpanel->requestCertificates();
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
