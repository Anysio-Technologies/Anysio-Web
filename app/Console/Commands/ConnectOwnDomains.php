<?php

namespace App\Console\Commands;

use App\Models\SiteDomain;
use App\Services\Sites\CpanelAddresses;
use App\Services\Sites\DnsLookup;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Puts verified own domains of live websites in cPanel, waits for their certificate, and marks them ready once
 * they open over HTTPS. Only then is <name>.anysio.com redirected to them.
 */
class ConnectOwnDomains extends Command
{
    /** Per run. The rest follow in the next runs. */
    private const LIMIT = 10;

    protected $signature = 'sites:connect-domains {--check : Only show where each domain stands}';

    protected $description = "Add customers' own domains to cPanel, with a free HTTPS certificate";

    public function handle(CpanelAddresses $cpanel, DnsLookup $dns): int
    {
        $serverIp = (string) config('sites.custom_domains.server_ip');
        if (config('sites.cpanel.document_root') === '' || $serverIp === '') {
            $this->error('Set WEB_CPANEL_DOCUMENT_ROOT and WEB_CUSTOM_DOMAIN_IP first.');

            return self::FAILURE;
        }

        // Least recently checked first, so domains that wait for DNS never hold up the others.
        $waiting = SiteDomain::query()->whereNotNull('verified_at')->whereNull('ready_at')
            ->whereHas('site', fn ($q) => $q->standing('live'))
            ->orderBy('last_checked_at')->limit(self::LIMIT)->get();
        if ($waiting->isEmpty()) {
            return self::SUCCESS;
        }

        $known = $cpanel->ownDomains();
        $added = false;
        $needsCertificate = false;
        $failed = false;
        foreach ($waiting as $domain) {
            $pointsHere = in_array($serverIp, $dns->a($domain->host), true);
            $inCpanel = in_array($domain->apex(), $known, true);
            if ($this->option('check')) {
                $this->line($domain->host.': '.match (true) {
                    ! $pointsHere => 'does not point to this server yet',
                    ! $inCpanel => 'would be added to cPanel',
                    default => 'in cPanel, waiting for HTTPS',
                });

                continue;
            }

            $domain->forceFill(['last_checked_at' => now()])->save();
            if (! $pointsHere) {
                continue;
            }
            if (! $inCpanel) {
                try {
                    $cpanel->addOwnDomain($domain->apex(), 'd-'.strtolower($domain->id));
                    $added = true;
                    $this->info("Added {$domain->apex()}");
                } catch (RuntimeException $e) {
                    // One refused domain must not stop the others.
                    report($e);
                    $failed = true;
                    $this->error("{$domain->apex()}: {$e->getMessage()}");
                }
            } elseif ($this->opensOverHttps($domain)) {
                $domain->forceFill(['ready_at' => now()])->save();
                $this->info("{$domain->host} is ready");
            } else {
                $needsCertificate = true;
            }
        }

        // At most every ten minutes for domains still waiting: each check covers the whole account.
        if ($added || ($needsCertificate && Cache::add('cpanel:own-domain-certificates', true, now()->addMinutes(10)))) {
            $cpanel->requestCertificates();
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** A trusted certificate, and this app answering for this domain (routes/sites.php "domain-check"). */
    private function opensOverHttps(SiteDomain $domain): bool
    {
        try {
            $response = Http::withUserAgent('AnysioWeb/1.0')->withoutRedirecting()->connectTimeout(5)->timeout(10)
                ->get($domain->url().'/_domain/check');
        } catch (ConnectionException) {
            return false;
        }

        return $response->ok() && trim($response->body()) === $domain->id;
    }
}
