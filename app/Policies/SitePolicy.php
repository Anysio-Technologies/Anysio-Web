<?php

namespace App\Policies;

use App\Models\Site;
use App\Models\User;

class SitePolicy
{
    /** The owner, and Anysio's system admins (accounts with admin access on Hub), who look after every website. */
    public function view(User $user, Site $site): bool
    {
        return $site->isOwnedBy($user) || $user->is_platform_admin;
    }

    /**
     * Customers need the free month or a paid period; otherwise the payment pop-up comes first.
     * A system admin can prepare or fix a website at any time: visitors still see it only while it is usable.
     */
    public function update(User $user, Site $site): bool
    {
        return $user->is_platform_admin || ($site->isOwnedBy($user) && $site->isUsable());
    }

    /** Going live always needs a running free month (not one still to be started) or a paid period, for admins too. */
    public function publish(User $user, Site $site): bool
    {
        return $this->view($user, $site) && $site->canBeLive();
    }

    /** Asking for an invoice is the customer's own decision; admins issue invoices on Hub. */
    public function pay(User $user, Site $site): bool
    {
        return $site->isOwnedBy($user) && $site->isUsable();
    }
}
