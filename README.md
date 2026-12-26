# Anysio Web

Customers build and manage an information website for their business (no shop or booking), and visitors see it at
**`<name>.anysio.com`**. Accounts, plans, invoices and payment approval live in **Anysio Hub**; this app is the designer,
the published websites, and the payment pop-up.

Stack: Laravel 12, MySQL/MariaDB, Blade + Alpine + Tailwind, shared components from `anysio/ui` (`../anysio-ui`).

## How it works

| Step | What happens |
|---|---|
| Sign up / "Add Anysio Web" on Hub | Hub creates the account and a **trialing** subscription (WEB-MONTHLY, 30 days free), then opens `APP_URL/auth/hub/redirect`. |
| Sign in | "Sign in with Anysio" (OAuth 2 + PKCE). Web stores no passwords; `users.hub_user_id` links to Hub. |
| First visit | Each subscription without a website gets one (`SiteProvisioner`; Hub learns the site id as the subscription `reference`). One website: straight to **Choose a design**, then the designer. |
| Designing | A page builder: customers add, move, hide and delete sections (top banner, about, services, highlights, gallery, big picture, reviews, questions, text, call to action, contact), pick each one's layout, background and text position, upload their own pictures and choose the look (6 styles, header, corners, fonts, colours). The 50 designs in `resources/sites/templates/<slug>/site.json` are starting points (own look and sections). `PageSchema` + `ContentSchema` check every value; colours via `/site-theme/<primary>-<accent>.css`. |
| Address | The customer picks `<name>` (3–40 chars, reserved names blocked, unique) in **Address & publish**. |
| Publish | Copies the draft to `sites.published`. Visitors only ever see that copy. |
| One free month per business | Before a website goes live (publish, new address, own domain) `FreeMonthGuard` sends its address, phone numbers and emails to Hub. In a free month, Hub refuses them when another account already used one; the customer can keep designing and **Pay now** (early invoice) to go live. Paid websites are never stopped. |
| Free month ends | Hub's daily renewal issues the invoice (7 days before) and marks the subscription `pending` after the end date. Web hears it by webhook. The designer shows the **payment pop-up** (invoice, bank account, receipt upload) and cannot be closed; the public website shows "temporarily unavailable" (503). |
| System admin | An account with admin access on Hub signs in the same way and starts at **All websites** (`/admin/websites`): search every customer's website, open its designer and draft preview, take it offline, and jump to the account or plan in Hub. No plan is needed. |
| Receipt | Uploaded here, sent to Hub (`POST /api/v1/accounts/{user}/invoices/{invoice}/payments`, same id). Anysio approves it in Hub Admin → Payments; Hub's `invoice.updated` and `subscription.updated` webhooks unlock the website. |

Access is checked from the copied subscription (`trialing`/`active` and end date in the future), the same rule as Hub,
so a website locks on its end date even before Hub's daily job runs.

## Security

- Portal (`APP_URL`) and websites (`WEB_PUBLIC_URL`) are routed by host name. Website routes have **no session,
  cookies or CSRF** (`site` middleware group), and session cookies are host-only (`SESSION_DOMAIN=null`): never set it
  to `.anysio.com`.
- Websites are data, not code: layouts escape every value, rich text is sanitised (`RichText`), links and phone numbers
  are checked, and pages are served with a strict CSP (no inline styles, scripts only with a nonce, no framing).
- Websites are routed to their owner only (`Route::bind('site')` scoped to the signed-in user; others get 404).
  Changes need the free month or a paid period (`SitePolicy::update`).
- System admins (`users.is_platform_admin`, copied from Hub at sign-in and by webhook) can open and edit every website, but
  publishing still needs a running free month (`Site::canBeLive`; a prepared website's month that has not started does not count) or paid period, and paying stays with the customer. `/admin/*` is 404 for
  everyone else. Their changes on customers' websites are kept in `admin_activities` (`RecordAdminActivity`).
- Hub webhooks are HMAC-signed, time-limited and applied once; older events never overwrite newer data.
- Receipts are kept on the private disk and sent to Hub; only JPG, PNG or PDF up to 5 MB.

## Run it on your computer (Docker, Windows)

Folders side by side: `AnysioHub`, `anysio-ui`, `AnysioWeb` (this repository). Start PMS and Hub first.

```bash
cp .env.example .env                       # then fill in the HUB_* lines (next step)
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec -u www-data app php artisan migrate
npm install && npm run build               # or: npm run dev
```

Before `docker compose up`, make the certificate for `https://anysio-web.local` (needs [mkcert](https://github.com/FiloSottile/mkcert)):

```bash
mkcert -cert-file docker/certs/anysio-web.local.pem -key-file docker/certs/anysio-web.local-key.pem anysio-web.local
```

Add `127.0.0.1 anysio-web.local` to `C:\Windows\System32\drivers\etc\hosts` (as administrator), and
`anysio-web.local web-app:443;` to the `map` in PMS's `docker/edge/nginx.conf`, then restart PMS's `edge` container.

Link it to Hub, in the **Hub** folder:

```bash
docker compose exec app php artisan hub:product-client web --url=https://anysio-web.local
```

Copy the four printed lines into this `.env`, then open <https://anysio-web.local>. Published websites open at
`http://<name>.anysio.localhost:8090` (Chrome, Edge and Firefox send every `*.localhost` to your own computer).

Database: `anysio_web`, from your computer at `127.0.0.1:3308` (inside Docker `mysql:3306`).

## Going live

- Portal at `https://web.anysio.com` (`APP_URL`), websites at `https://{name}.anysio.com` (`WEB_PUBLIC_URL`).
- DNS: `A`/`CNAME` for `web.anysio.com` and a wildcard `*.anysio.com` to this server. Keep explicit records for
  `hub`, `pms`, `www` and the rest, which win over the wildcard.
- TLS: one wildcard certificate for `*.anysio.com` (Let's Encrypt DNS-01, or Cloudflare).
  Without one, on cPanel: set `WEB_CPANEL_DOCUMENT_ROOT=Anysio_Web/public` and add the cron job
  `* * * * * /usr/local/bin/ea-php84 /home/<account>/Anysio_Web/artisan schedule:run >/dev/null 2>&1`. Every minute
  `sites:add-addresses` adds new live websites' addresses to cPanel and asks AutoSSL for their certificates
  (`--check` only lists them). A new website can show a certificate warning for its first few minutes.
  With `WEB_CUSTOM_DOMAIN_IP` set too, `sites:connect-domains` does the same for customers' own domains: once one points
  here it becomes a cPanel addon domain (the hosting plan limits how many; remove old ones by hand in cPanel → Domains).
- Web server: send `web.anysio.com` and `*.anysio.com` to `public/`. Set `TRUSTED_PROXIES` behind a proxy.
- On Hub: `hub:product-client web --url=https://web.anysio.com` and set the product's address in Admin → Products.
- Own domains: point `sites.anysio.com` (`WEB_CUSTOM_DOMAIN_CNAME`) at this server, set `WEB_CUSTOM_DOMAIN_IP`, and use
  on-demand TLS (`deploy/Caddyfile`).

- Anysio credit and ad: every website links "Website by Anysio Web" to `WEB_PRODUCT_URL` and shows Anysio's ad above the footer
  (`partials/anysio-ad.php`) and as a logo tab on the left edge (`partials/anysio-tab.php`). `WEB_SHOW_AD=false` hides both everywhere. Demo pages show their demo bar instead.

## Own domains and Google

- **Own domain:** in **Address & publish → Your own domain** the customer enters `mybusiness.com` or `www.mybusiness.com`.
  They add a TXT record `_anysio.<domain>` = `anysio-site-verification=<code>` (proves ownership), a CNAME for `www`
  to `WEB_CUSTOM_DOMAIN_CNAME` and, for the bare domain, an A record to `WEB_CUSTOM_DOMAIN_IP`, then press **Check DNS**.
  Only verified domains are served and get a certificate. The other spelling (with or without `www.`) and
  `<name>.anysio.com` redirect (301) to it, so Google lists one address.
- **Until the own domain opens over HTTPS** (`site_domains.ready_at`), `<name>.anysio.com` stays the website's address.
- **HTTPS for own domains:** on cPanel see "Going live". Elsewhere Caddy on-demand TLS, which asks `/_tls/ask?domain=` (answers only to `WEB_TLS_ASK_IPS`,
  default this machine). Example: `deploy/Caddyfile`.
- **Google:** every published page has its title and description, `rel=canonical` and `og:url` (own domain, else
  `<name>.anysio.com`), schema.org data, `/robots.txt` with the sitemap and `/sitemap.xml`. Previews, demos, unpublished and
  unpaid websites are `noindex` or `Disallow`. Customers can paste their Google Search Console "HTML tag" code.

## Commands

| Command | What |
|---|---|
| `docker compose exec -u www-data app php artisan test` | All tests (Hub calls are faked). Without `-u www-data` the log file belongs to root and pages fail with "Permission denied" (fix: `docker compose restart app`). |
| `php artisan sites:build-css` | Rebuild each design's `site.css` after changing `resources/sites/css/base.css` or a `theme.css`. `--check` for CI. |
| `docker compose exec -u www-data app php artisan sites:prepare-customers` | Creates an account on Hub and a draft website for each business in `database/customers` (or only the ones named). Safe to run again: websites that exist are kept. `--check` only checks the files, `--refresh` puts the prepared draft back. |

### Websites prepared for businesses

`database/customers/<key>.json` holds one website per business (name, country, design, suggested address, page document),
only with details the business publishes itself. The command gives each one its own Hub account without a password or a real
email, so nobody is contacted. Nothing is published, and the free month has not started: at handover a system admin sets the
owner's email on Hub and presses "Start free trial today". `HUB_PREPARED_PLAN_CODE` picks the package (default `WEB-MONTHLY`).

The businesses' own pictures belong to them, so they are never in this repository. A file names them as `picture:003.jpg`; put
them in `storage/app/private/prepared-pictures/<key>/` before running the command, and they become uploads of that website.
Pictures that are not there are left out (or show the design's own drawing). Ask the business before publishing its pictures.

## Where to look

- Hub: `app/Services/Hub` (`HubClient`, `HubSync`), `HubLoginController`, `HubWebhookController`.
- Designer: `SiteController`, `resources/views/sites`, `app/Services/Sites` (`TemplateCatalog`, `ContentSchema`, `SiteRenderer`, `Builder/*` for sections, presets and the document, `MediaUploader`); editor `resources/js/builder.js`.
- System admin: `Admin\WebsiteController`, `resources/views/admin`, `SitePolicy`, middleware `platform.admin` and `admin.activity`.
- Payment: `BillingController`, `resources/views/components/billing`, `resources/views/sites/_billing.blade.php`.
- Published websites: `routes/sites.php`, `PublicSiteController`.
