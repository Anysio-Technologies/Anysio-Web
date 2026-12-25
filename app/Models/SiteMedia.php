<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A picture a customer uploaded for their website (re-encoded on upload, see MediaUploader). */
class SiteMedia extends Model
{
    use HasUlids;

    protected $table = 'site_media';

    protected $fillable = ['path', 'mime', 'width', 'height', 'bytes', 'original_name'];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /** How page content refers to it. */
    public function ref(): string
    {
        return 'media:'.strtolower($this->id);
    }

    public function url(): string
    {
        return '/site-media/'.strtolower($this->id);
    }

    /** @return array{id: string, ref: string, url: string, width: int, height: int, name: string|null} */
    public function toEditor(): array
    {
        return [
            'id' => strtolower($this->id), 'ref' => $this->ref(), 'url' => $this->url(),
            'width' => $this->width, 'height' => $this->height, 'name' => $this->original_name,
        ];
    }
}
