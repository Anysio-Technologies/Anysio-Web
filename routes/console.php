<?php

use Illuminate\Support\Facades\Schedule;

// Only on cPanel hosting without a wildcard certificate (README: "Going live").
Schedule::command('sites:add-addresses')->everyMinute()->withoutOverlapping(10)
    ->when(fn () => config('sites.cpanel.document_root') !== '');
Schedule::command('sites:connect-domains')->everyMinute()->withoutOverlapping(10)
    ->when(fn () => config('sites.cpanel.document_root') !== '' && config('sites.custom_domains.server_ip'));
