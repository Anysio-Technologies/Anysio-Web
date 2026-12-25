<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Services\Hub\HubClient;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** A system admin finds any customer's website. Editing uses the customer's own designer (SiteController, SitePolicy). */
class WebsiteController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));
        $status = (string) $request->string('status');

        return view('admin.websites.index', [
            'search' => $search,
            'status' => $status,
            'sites' => Site::with(['user', 'subscription', 'domain'])
                ->when($search !== '', fn ($query) => $query->search($search))
                ->standing($status)
                ->latest()->orderBy('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function show(Site $site, HubClient $hub): View
    {
        $site->load(['user', 'subscription', 'domain']);

        return view('admin.websites.show', [
            'site' => $site,
            'invoice' => $site->subscription?->openInvoice(),
            'activities' => $site->adminActivities()->with('user')->limit(20)->get(),
            // Accounts, plans and payments are managed on Hub, with the same admin account.
            'accountUrl' => $hub->url('admin/users/'.$site->user->hub_user_id),
            'subscriptionUrl' => $site->subscription ? $hub->url('admin/subscriptions/'.$site->subscription->id) : null,
        ]);
    }
}
