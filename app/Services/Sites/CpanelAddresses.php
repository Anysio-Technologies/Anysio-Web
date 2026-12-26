<?php

namespace App\Services\Sites;

use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * The addresses (<name>.anysio.com) of the cPanel account this app runs in, through cPanel's own `uapi` command.
 * Each address added gets a free certificate from AutoSSL. It only lists and adds: nothing is changed or removed.
 */
class CpanelAddresses
{
    public function __construct(private readonly string $rootDomain, private readonly string $documentRoot) {}

    /** @return list<string> names already in cPanel, e.g. "web" for web.anysio.com */
    public function names(): array
    {
        $domains = (array) ($this->call('DomainInfo', 'list_domains')['sub_domains'] ?? []);
        $end = '.'.$this->rootDomain;

        return array_values(array_map(
            fn (string $host) => substr($host, 0, -strlen($end)),
            array_filter($domains, fn (string $host) => str_ends_with($host, $end)),
        ));
    }

    public function add(string $name): void
    {
        $this->call('SubDomain', 'addsubdomain', ['domain' => $name, 'rootdomain' => $this->rootDomain, 'dir' => $this->documentRoot]);
    }

    /** Asks cPanel to get certificates for addresses that have none. It also does this by itself every day. */
    public function requestCertificates(): void
    {
        $this->call('SSL', 'start_autossl_check');
    }

    /**
     * @param  array<string, string>  $arguments
     * @return array<string, mixed>
     */
    private function call(string $module, string $function, array $arguments = []): array
    {
        // A list, not a string: no shell reads it.
        $command = ['uapi', '--output=json', $module, $function];
        foreach ($arguments as $key => $value) {
            $command[] = $key.'='.str_replace('%2F', '/', rawurlencode($value));
        }
        $run = Process::timeout(60)->run($command);
        $result = json_decode($run->output(), true)['result'] ?? null;
        if (! $run->successful() || (int) ($result['status'] ?? 0) !== 1) {
            throw new RuntimeException("cPanel {$module}::{$function} failed: ".(implode(' ', (array) ($result['errors'] ?? [])) ?: 'no answer'));
        }

        return (array) ($result['data'] ?? []);
    }
}
