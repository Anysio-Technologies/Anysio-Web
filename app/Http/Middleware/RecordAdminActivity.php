<?php

namespace App\Http\Middleware;

use App\Models\AdminActivity;
use App\Models\Site;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Remembers who at Anysio changed a customer's website. Runs on the designer's routes; owners are not recorded. */
class RecordAdminActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $site = $request->route('site');
        $action = (string) $request->route()?->getName();
        $failed = $response->getStatusCode() >= 400 || ($response->exception ?? null) !== null;
        if (! $failed && isset(AdminActivity::ACTIONS[$action]) && $site instanceof Site && ! $site->isOwnedBy($request->user())) {
            AdminActivity::create([
                'user_id' => $request->user()->id, 'site_id' => $site->id, 'action' => $action, 'ip_address' => $request->ip(),
            ]);
        }

        return $response;
    }
}
