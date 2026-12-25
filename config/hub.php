<?php

return [
    // Anysio Hub: accounts, sign-in (OAuth 2 + PKCE), subscriptions, invoices and payments.
    'url' => rtrim((string) env('HUB_URL', ''), '/'),
    'client_id' => env('HUB_CLIENT_ID'),
    'client_secret' => env('HUB_CLIENT_SECRET'),
    'webhook_secret' => env('HUB_WEBHOOK_SECRET'),

    // Seconds a signed webhook stays valid (replay protection).
    'webhook_tolerance' => 300,

    'timeout' => 10,

    // Hub package for the websites Anysio prepares for businesses (sites:prepare-customers).
    'prepared_plan_code' => env('HUB_PREPARED_PLAN_CODE', 'WEB-MONTHLY'),

    // Where people without an Anysio account create one (Hub's Anysio Web sign-up with the package picker).
    'signup_url' => env('HUB_SIGNUP_URL') ?: rtrim((string) env('HUB_URL', ''), '/').'/register/web',
];
