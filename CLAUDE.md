# Anysio Web

Website builder for small businesses: customers design an information website and publish it at `<name>.anysio.com`.
Accounts, plans, invoices and payment approval are on Anysio Hub (`../AnysioHub`); this app mirrors what it needs.
Stack: Laravel 12, Blade + Alpine + Tailwind, Vite. Shared UI package `anysio/ui` (`../anysio-ui`). `README.md` has the flow.

## Always

- Open only the files the task needs; reuse services and components; small focused changes.
- Never say tests passed unless you ran them. Run the matching test in `tests/` first.
- No destructive operations (dropping tables, deleting data, force-push) without approval.

## Rules that keep it safe

- Websites are data, never code: a page is sections (type, layout, background, content) in `sites.page`, checked by
  `Builder\PageSchema` + `ContentSchema`. New section types go in `Builder\SectionLibrary` with a file in
  `resources/sites/sections/`; only listed types are ever rendered. Every value is printed with `e()`.
- Designs (`resources/sites/templates/<slug>/site.json`) are data too: sample content (`fields`) plus look and starting
  sections (`design`). The sample business is always made up (example.com, 555-01xx), never a real one. Layout files get only `$site`, `$page`, `$settings`, `$links`, `$asset`, `$picture`, `$partial`,
  `$section`, `$nonce`, `$isDemo`, `$isEditing`.
- Customer pictures go through `MediaUploader` (redrawn as WebP, private disk, served at `/site-media/<id>`).
  No inline styles or scripts (CSP). After CSS changes run `php artisan sites:build-css`.
- Public website routes (`routes/sites.php`) must stay without sessions or cookies. Portal routes stay bound to `APP_URL`'s host.
- Hub decides billing. Do not change subscription or invoice copies except through `HubSync`.

## UI

Same look as Hub and PMS: indigo, uppercase buttons and labels, dates `dd/mm/yyyy`, money `RM 1,234.00` (`App\Support\Money`).
Use `anysio/ui` components (`x-form.*`, `x-ui.*`); change them in `../anysio-ui`, never by copying.
