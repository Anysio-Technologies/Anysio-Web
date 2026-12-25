<?php

namespace App\Services\Sites\Prepared;

use InvalidArgumentException;
use JsonException;

/** Reads the prepared websites in config('sites.customers_path'), one JSON file per business. */
class PreparedCustomerCatalog
{
    public function __construct(private readonly string $root) {}

    /** @return list<string> */
    public function keys(): array
    {
        return array_map(fn (string $file) => basename($file, '.json'), glob($this->root.'/*.json') ?: []);
    }

    public function find(string $key): PreparedCustomer
    {
        if (preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $key) !== 1 || ! is_file("{$this->root}/{$key}.json")) {
            throw new InvalidArgumentException("There is no prepared website called {$key}.");
        }
        try {
            $data = json_decode((string) file_get_contents("{$this->root}/{$key}.json"), true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidArgumentException("{$key}.json is not valid JSON.", 0, $e);
        }
        foreach (['name', 'country', 'design', 'address', 'page'] as $field) {
            if (empty($data[$field])) {
                throw new InvalidArgumentException("{$key}.json is missing \"{$field}\".");
            }
        }

        return new PreparedCustomer($key, $data['name'], $data['country'], $data['design'], $data['address'], $data['page']);
    }
}
