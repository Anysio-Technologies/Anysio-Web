<?php

namespace App\Services\Sites\Prepared;

use App\Models\Site;
use App\Models\SiteMedia;
use App\Services\Sites\MediaUploader;
use Illuminate\Http\UploadedFile;

/**
 * Pictures from a business's own website, for the website Anysio prepares for it. They belong to the business, so
 * they are never part of this (public) repository: they are in config('sites.customers_pictures_path')/<key>/ on
 * the computer that runs the import, and become normal uploads of the website.
 *
 * A prepared file names one as "picture:003.jpg", or "picture:003.jpg|asset:img/hero.svg" to say what to show
 * where the picture is not there. The ending may differ: websites often serve 003.webp or 003.png as "a jpg".
 */
class PreparedPictures
{
    private const TYPES = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    private const PATTERN = '/^picture:([a-z0-9][a-z0-9_-]*\.(?:jpe?g|png|webp|gif))(?:\|(.*))?$/';

    public function __construct(private readonly MediaUploader $uploader, private readonly string $root) {}

    /** The page with every "picture:" replaced: by the website's own upload, or without $site by its fallback. */
    public function resolve(PreparedCustomer $customer, ?Site $site = null): array
    {
        return $this->map($customer->page, function (string $name, string $fallback) use ($customer, $site): string {
            $path = $site === null ? null : $this->path($customer, $name);

            return $path !== null ? $this->upload($site, $path)->ref() : $fallback;
        });
    }

    /** @return list<string> pictures the file names that are not on this computer */
    public function missing(PreparedCustomer $customer): array
    {
        $missing = [];
        $this->map($customer->page, function (string $name) use ($customer, &$missing): string {
            if ($this->path($customer, $name) === null) {
                $missing[$name] = true;
            }

            return '';
        });

        return array_map('strval', array_keys($missing));
    }

    /** Importing again uses the same upload, as long as the picture did not change. */
    private function upload(Site $site, string $path): SiteMedia
    {
        $name = pathinfo($path, PATHINFO_FILENAME).'-'.substr((string) sha1_file($path), 0, 8);

        return $site->media()->where('original_name', $name)->first()
            ?? $this->uploader->store($site, new UploadedFile($path, $name.'.'.pathinfo($path, PATHINFO_EXTENSION), test: true));
    }

    /** The picture on this computer, also when it is saved with another ending; null when it is not there. */
    private function path(PreparedCustomer $customer, string $name): ?string
    {
        $base = "{$this->root}/{$customer->key}/".pathinfo($name, PATHINFO_FILENAME);
        foreach ([pathinfo($name, PATHINFO_EXTENSION), ...self::TYPES] as $type) {
            if (is_file("{$base}.{$type}")) {
                return "{$base}.{$type}";
            }
        }

        return null;
    }

    /** @param  callable(string, string): string  $replace  given the file name and the fallback */
    private function map(array $values, callable $replace): array
    {
        array_walk_recursive($values, function (mixed &$value) use ($replace): void {
            if (is_string($value) && preg_match(self::PATTERN, $value, $match) === 1) {
                $value = $replace($match[1], $match[2] ?? '');
            }
        });

        return $values;
    }
}
