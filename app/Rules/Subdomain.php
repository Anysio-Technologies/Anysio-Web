<?php

namespace App\Rules;

use App\Models\Site;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/** A website address name: <name>.anysio.com. Lower-case letters, numbers and single hyphens; not reserved; free. */
class Subdomain implements ValidationRule
{
    public const PATTERN = '/^(?=.{3,40}$)[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public function __construct(private readonly ?string $ignoreSiteId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $name = is_string($value) ? $value : '';
        if (preg_match(self::PATTERN, $name) !== 1) {
            $fail('Use 3 to 40 lower-case letters or numbers. Hyphens may go between them, e.g. sarah-guest-house.');

            return;
        }
        if (in_array($name, config('sites.reserved_names'), true) || str_starts_with($name, 'xn--')) {
            $fail('That name is reserved. Please pick another.');

            return;
        }
        // Released names stay taken while the old website is in the bin, so links never jump to someone else.
        $taken = Site::withTrashed()->where('subdomain', $name)
            ->when($this->ignoreSiteId, fn ($q) => $q->whereKeyNot($this->ignoreSiteId))->exists();
        if ($taken) {
            $fail('That name is already taken. Please pick another.');
        }
    }

    /** Turns a business name into a suggested address name. */
    public static function suggest(string $name): string
    {
        $slug = trim(substr(Str::slug($name), 0, 40), '-');

        return strlen($slug) >= 3 ? $slug : '';
    }
}
