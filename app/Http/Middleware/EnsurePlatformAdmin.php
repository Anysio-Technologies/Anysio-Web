<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Admin pages: only accounts with admin access on Hub. Read from the database on each request, so removing it on Hub ends it here. */
class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        // 404, not 403, like other people's websites: customers are not told the page exists.
        abort_unless($request->user()?->is_platform_admin, 404);

        return $next($request);
    }
}
