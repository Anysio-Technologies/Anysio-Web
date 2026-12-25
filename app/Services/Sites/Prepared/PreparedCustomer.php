<?php

namespace App\Services\Sites\Prepared;

/** A business Anysio built a website for before it signed up: one file in database/customers. */
final class PreparedCustomer
{
    /**
     * @param  string  $key  never changes: Hub finds the business's account by it
     * @param  string  $design  slug of the website design
     * @param  string  $address  suggested <address>.anysio.com
     * @param  array<string, mixed>  $page  the website, in PageSchema's shape
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $country,
        public readonly string $design,
        public readonly string $address,
        public readonly array $page,
    ) {}
}
