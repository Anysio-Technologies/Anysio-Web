<?php

$publicUrl = (string) env('WEB_PUBLIC_URL', 'https://{name}.anysio.com');
// "x.anysio.com" -> "anysio.com"
$publicDomain = substr((string) parse_url(str_replace('{name}', 'x', $publicUrl), PHP_URL_HOST), 2);

return [
    /*
     * Address of every published website. {name} is the name the customer picks.
     * Live: https://{name}.anysio.com (wildcard DNS and a wildcard certificate for *.anysio.com).
     * This computer: http://{name}.anysio.localhost:8090 (browsers send *.localhost to this computer).
     */
    'public_url' => $publicUrl,

    // The part after {name}, e.g. anysio.com. Requests for <name>.<this> show that customer's website.
    'public_domain' => $publicDomain ?: 'anysio.com',

    // Names nobody may take, because Anysio uses them or they mislead visitors.
    'reserved_names' => [
        'www', 'web', 'hub', 'api', 'app', 'apps', 'admin', 'administrator', 'root', 'mail', 'email', 'smtp', 'imap', 'pop', 'ftp', 'sftp',
        'ns', 'ns1', 'ns2', 'dns', 'mx', 'pms', 'social', 'anysio', 'status', 'help', 'support', 'docs', 'blog', 'news', 'cdn', 'static',
        'assets', 'media', 'files', 'img', 'images', 'dev', 'staging', 'stage', 'test', 'testing', 'demo', 'demos', 'portal', 'billing',
        'pay', 'payment', 'payments', 'invoice', 'invoices', 'login', 'logout', 'signin', 'signup', 'register', 'account', 'accounts',
        'dashboard', 'secure', 'security', 'auth', 'oauth', 'sso', 'id', 'my', 'shop', 'store', 'webmail', 'cpanel', 'whm', 'autodiscover',
        'autoconfig', 'localhost', 'internal', 'official', 'verify', 'verification', 'bank', 'gov',
    ],

    // Shared section partials, base stylesheet and the website designs (one folder each, with site.json).
    'templates_path' => resource_path('sites/templates'),
    'partials_path' => resource_path('sites/partials'),
    'base_css_path' => resource_path('sites/css/base.css'),
];
