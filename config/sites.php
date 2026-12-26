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

    /*
     * Customers' own domains. They point www at the CNAME target and the bare domain at the server address,
     * then prove ownership with a TXT record. HTTPS certificates are issued on demand (README: "Own domains").
     */
    'custom_domains' => [
        'cname_target' => env('WEB_CUSTOM_DOMAIN_CNAME', 'sites.anysio.com'),
        'server_ip' => env('WEB_CUSTOM_DOMAIN_IP'),
        // Who may ask /_tls/ask (the web server on this machine).
        'tls_ask_ips' => array_filter(explode(',', (string) env('WEB_TLS_ASK_IPS', '127.0.0.1,::1'))),
    ],

    /*
     * cPanel hosting without a wildcard certificate: `sites:add-addresses` adds each live website's address to
     * cPanel, which gives it a free certificate, and `sites:connect-domains` does the same for customers' own
     * domains (needs WEB_CUSTOM_DOMAIN_IP). The folder is this app's public/ from the account's home,
     * e.g. Anysio_Web/public. Empty = off.
     */
    'cpanel' => [
        'document_root' => (string) env('WEB_CPANEL_DOCUMENT_ROOT', ''),
    ],

    // "Website by Anysio Web" in every website's footer, and Anysio's ad above it, go here.
    'product_url' => env('WEB_PRODUCT_URL', 'https://anysio.com/products/web'),
    'show_ad' => (bool) env('WEB_SHOW_AD', true),

    // Names nobody may take, because Anysio uses them or they mislead visitors.
    'reserved_names' => [
        'www', 'web', 'hub', 'api', 'app', 'apps', 'admin', 'administrator', 'root', 'mail', 'email', 'smtp', 'imap', 'pop', 'ftp', 'sftp',
        'ns', 'ns1', 'ns2', 'dns', 'mx', 'pms', 'social', 'anysio', 'status', 'help', 'support', 'docs', 'blog', 'news', 'cdn', 'static',
        'assets', 'media', 'files', 'img', 'images', 'dev', 'staging', 'stage', 'test', 'testing', 'demo', 'demos', 'portal', 'billing',
        'pay', 'payment', 'payments', 'invoice', 'invoices', 'login', 'logout', 'signin', 'signup', 'register', 'account', 'accounts',
        'dashboard', 'secure', 'security', 'auth', 'oauth', 'sso', 'id', 'my', 'shop', 'store', 'webmail', 'cpanel', 'whm', 'autodiscover',
        'autoconfig', 'localhost', 'internal', 'official', 'verify', 'verification', 'bank', 'gov',
        'creative', 'test-pms',
    ],

    // Shared section partials, base stylesheet and the website designs (one folder each, with site.json).
    'templates_path' => resource_path('sites/templates'),
    // Websites Anysio prepared for businesses, one JSON file each (sites:prepare-customers).
    'customers_path' => database_path('customers'),
    // The businesses' own pictures for them, <key>/<file>. Never in Git: they belong to the businesses.
    'customers_pictures_path' => storage_path('app/private/prepared-pictures'),
    'partials_path' => resource_path('sites/partials'),
    'sites_path' => resource_path('sites'),
    'base_css_path' => resource_path('sites/css/base.css'),
];
