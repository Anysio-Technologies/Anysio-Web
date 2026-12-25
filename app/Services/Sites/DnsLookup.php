<?php

namespace App\Services\Sites;

/** Reads public DNS. A class of its own so tests can answer instead of the internet. */
class DnsLookup
{
    /** @return list<string> the TXT values at this name */
    public function txt(string $name): array
    {
        $records = @dns_get_record($name, DNS_TXT);

        return array_values(array_map(
            fn (array $r) => (string) ($r['txt'] ?? implode('', (array) ($r['entries'] ?? []))),
            is_array($records) ? $records : []
        ));
    }
}
