<?php

namespace App\Services\Sites;

/** The icons every design can use (symbols in partials/icons.php). */
class IconSet
{
    /** @var list<string>|null */
    private ?array $names = null;

    public function __construct(private readonly string $iconsFile) {}

    /** @return list<string> */
    public function names(): array
    {
        if ($this->names === null) {
            preg_match_all('/id="i-([a-z0-9-]+)"/', (string) @file_get_contents($this->iconsFile), $m);
            $this->names = array_values(array_unique($m[1]));
        }

        return $this->names;
    }

    public function has(string $name): bool
    {
        return in_array($name, $this->names(), true);
    }
}
