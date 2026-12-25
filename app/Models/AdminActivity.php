<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One change a system admin made on a customer's website (RecordAdminActivity). Never edited afterwards. */
class AdminActivity extends Model
{
    public const UPDATED_AT = null;

    /** Recorded route names and how they read. The live preview is left out: it saves nothing. */
    public const ACTIONS = [
        'sites.design.update' => 'Changed the design',
        'sites.content.update' => 'Edited the page',
        'sites.address.update' => 'Changed the website address',
        'sites.publish' => 'Published',
        'sites.unpublish' => 'Took the website offline',
        'sites.media.store' => 'Added a picture',
        'sites.media.destroy' => 'Deleted a picture',
        'sites.domain.store' => 'Added an own domain',
        'sites.domain.verify' => 'Connected the own domain',
        'sites.domain.destroy' => 'Removed the own domain',
        'sites.google.update' => 'Changed the Google code',
    ];

    protected $fillable = ['user_id', 'site_id', 'action', 'ip_address'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function label(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }
}
