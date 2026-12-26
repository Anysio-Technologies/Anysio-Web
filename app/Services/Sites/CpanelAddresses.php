<?php

namespace App\Services\Sites;

use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * The addresses (<name>.anysio.com and customers' own domains) of the cPanel account this app runs in, through
 * cPanel's own commands. Each address added gets a free certificate from AutoSSL. It only lists and adds: nothing is changed or removed.
 */
class CpanelAddresses
{
    public function __construct(private readonly string $rootDomain, private readonly string $documentRoot) {}

    /** @return list<string> names already in cPanel, e.g. "web" for web.anysio.com */
    public function names(): array
    {
        $domains = (array) ($this->uapi('DomainInfo', 'list_domains')['sub_domains'] ?? []);
        $end = '.'.$this->rootDomain;

        return array_values(array_map(
            fn (string $host) => substr($host, 0, -strlen($end)),
            array_filter($domains, fn (string $host) => str_ends_with($host, $end)),
        ));
    }

    public function add(string $name): void
    {
        $this->uapi('SubDomain', 'addsubdomain', ['domain' => $name, 'rootdomain' => $this->rootDomain, 'dir' => $this->documentRoot]);
    }

    /** @return list<string> customers' own domains already in cPanel, without "www." */
    public function ownDomains(): array
    {
        return array_values((array) ($this->uapi('DomainInfo', 'list_domains')['addon_domains'] ?? []));
    }

    /**
     * A customer's own domain; it also answers on "www.".
     *
     * @param  string  $label  cPanel needs a name of our own domain behind it, used nowhere else
     */
    public function addOwnDomain(string $domain, string $label): void
    {
        // Only the older API 2 can do this.
        $result = $this->run(['cpapi2', '--output=json', 'AddonDomain', 'addaddondomain'],
            ['newdomain' => $domain, 'subdomain' => $label, 'dir' => $this->documentRoot, 'ftp_is_optional' => '1'])['cpanelresult'] ?? [];
        $answer = $result['data'][0] ?? [];
        if ((int) ($answer['result'] ?? 0) !== 1) {
            throw new RuntimeException('cPanel AddonDomain::addaddondomain failed: '.($answer['reason'] ?? $result['error'] ?? 'no answer'));
        }
    }

    /** Asks cPanel to get certificates for addresses that have none. It also does this by itself every day. */
    public function requestCertificates(): void
    {
        $this->uapi('SSL', 'start_autossl_check');
    }

    /**
     * @param  array<string, string>  $arguments
     * @return array<string, mixed>
     */
    private function uapi(string $module, string $function, array $arguments = []): array
    {
        $result = $this->run(['uapi', '--output=json', $module, $function], $arguments)['result'] ?? [];
        if ((int) ($result['status'] ?? 0) !== 1) {
            throw new RuntimeException("cPanel {$module}::{$function} failed: ".(implode(' ', (array) ($result['errors'] ?? [])) ?: 'no answer'));
        }

        return (array) ($result['data'] ?? []);
    }

    /**
     * @param  list<string>  $command  a list, not a string: no shell reads it
     * @param  array<string, string>  $arguments
     * @return array<string, mixed>
     */
    private function run(array $command, array $arguments): array
    {
        foreach ($arguments as $key => $value) {
            $command[] = $key.'='.str_replace('%2F', '/', rawurlencode($value));
        }

        return (array) json_decode(Process::timeout(60)->run($command)->output(), true);
    }
}
