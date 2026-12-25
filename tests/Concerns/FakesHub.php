<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\Http;

trait FakesHub
{
    /**
     * Hub's answer when a website is about to go live, plus any other Hub answers a test needs.
     *
     * @param  list<string>  $matched  what another account already used (none: it may go live)
     */
    protected function fakeHubGoLive(array $matched = [], array $more = []): void
    {
        Http::preventStrayRequests();
        Http::fake($more + [
            'hub.anysio.test/oauth/token' => Http::response(['access_token' => 'server', 'expires_in' => 3600]),
            'hub.anysio.test/api/v1/accounts/*/trial-claims' => Http::response(['allowed' => $matched === [], 'matched' => $matched]),
        ]);
    }
}
