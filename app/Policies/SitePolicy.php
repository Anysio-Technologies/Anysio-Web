<?php

namespace App\Policies;

use App\Models\Site;
use App\Models\User;

class SitePolicy
{
    /** Only the owner opens a website in the designer. */
    public function view(User $user, Site $site): bool
    {
        return $site->user_id === $user->id;
    }

    /** Changes need the free month or a paid period; otherwise the payment pop-up comes first. */
    public function update(User $user, Site $site): bool
    {
        return $this->view($user, $site) && $site->isUsable();
    }
}
