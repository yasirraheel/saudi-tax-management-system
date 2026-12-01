# Mizan - Saudi Accounting and VAT (Laravel)

A multi-tenant Saudi accounting and VAT preparation app, built in Laravel with Blade.
The design is the approved Mizan template (Coolors palette: green #04E762, gold #F5B700, blue #00A1E4, magenta #DC0073, lime #89FC00). **Do not change the palette or the design system.** All styling lives in one file, `public/css/app.css`, and all front-end behaviour in `public/js/app.js` (theme light/dark/system, English/Arabic language switch with RTL, flash messages, scroll animations). There is no build step and no Node requirement.

Current state: real multi-tenant app. Authentication is live with two separate guards (company users on `web`, platform admins on `admin`), and all tenant data is Eloquent-backed and scoped to the signed-in user's company. The Zoho Books adoption is under way: Part 1 (auth foundation), Part 2 (documents engine), Part 3 (banking), Part 4 (accountant) and Part 5 (VAT return and reports) are done. Invoices and bills carry real line items with per-line tax and discount, tax exclusive/inclusive modes, Zoho style statuses (Draft, Sent/Open, Partially Paid, Paid), payments received/made that settle balances and move bank account balances, credit notes and vendor credits that apply up to what a document owes and keep the rest as open credit, an Items catalogue, and delete-with-confirm on every list. Banking is real: multiple accounts (Bank, Credit Card, Cash) with opening balances, manual money in/out, CSV statement import whose lines wait uncategorized until they are categorized (they then join the books) or matched to a recorded payment (never double counted), and reconciliation against a statement ending balance. Payments recorded on an invoice or bill also appear in their account as matched lines, so an account balance always equals its opening balance plus its counted lines. The accountant layer is real double entry: every company gets the Saudi default chart of accounts, and every invoice, bill, expense, payment, credit note and vendor credit posts a balanced journal entry on its own (drafts post nothing; edits repost; deletes remove the entry). Manual journals refuse to save unless total debits equal total credits. The chart shows live balances with a ledger per account, and the trial balance reads straight from the journal. The VAT return is the ZATCA 16-box form built live from the period's documents (month or quarter), with credit notes and vendor credits as in-box adjustments, manual per-box adjustments, box 15 corrections, a PDF download, and a filing action that posts the settlement journal into VAT Payable. Reports are 14 strong, all with PDF: P&L and balance sheet, trial balance and general ledger from the journal, account transactions, VAT reconciliation and a VAT audit report, receivables and payables aging on balances due, sales by customer and by item, purchases by vendor, expenses by category and counted cash flow. Still demo-grade: the forgot/reset password flow (no mail server yet).

## COLOR PALETTE: STRICT, LOCKED, READ FIRST

This project's colors are locked by the owner in **[PALETTE.md](PALETTE.md)**.
The only brand colors are green `#04E762`, blue `#00A1E4`, magenta
`#DC0073`, gold `#F5B700` and lime `#89FC00`, plus the documented shades
of those same hues. Any AI agent or developer working on this project
must read PALETTE.md before touching CSS or views, must never introduce
a new hue, and must keep every control visible in both the light and
dark themes. No exceptions.

## Requirements

- PHP 8.2 or higher (with sqlite3 or mysql extensions)
- Composer 2
- SQLite (zero config, default) or MySQL / MariaDB

## Quick start (local machine, SQLite)

```bash
git clone <repo-url> mizan-app
cd mizan-app
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Then open:

- Landing site: http://127.0.0.1:8000/
- Tenant app: http://127.0.0.1:8000/app
- Super admin: http://127.0.0.1:8000/admin
- Sign in: http://127.0.0.1:8000/login

## Database

Two ways to get the same data:

1. **Migrations + seeders (recommended, works for SQLite and MySQL):** `php artisan migrate --seed`
2. **Ready-made SQL dump (SQLite format):** `database/database.sql` - import into an empty SQLite file, for example `sqlite3 database/database.sqlite < database/database.sql`

For MySQL: create an empty database, set `DB_CONNECTION=mysql` and the `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` values in `.env`, then run option 1.

Seeded demo accounts (password for all: `password`):

| Email | Role | Signs in at |
| --- | --- | --- |
| admin@mizan.sa | Platform Admin | `/admin/login` |
| ahmed@alnoor.sa | Company Owner (Al Noor Trading LLC) | `/login` |
| fatima@alnoor.sa | Accountant | `/login` |
| sara@jeddahfoods.sa | Company Owner (Jeddah Foods Group) | `/login` |

Demo fixture used everywhere: sales SAR 20,000 + VAT 3,000 = 23,000; purchases SAR 12,000 + VAT 1,800 = 13,800; **net VAT due SAR 1,200**.

Authentication is real (Part 1 of the Zoho adoption). Company users and platform admins use two separate guards (`web` and `admin`), two separate tables (`users` and `admins`) and two separate route areas (`/app` and `/admin`), so an admin and a company user can be signed in at the same time in two tabs of one browser. Registering at `/register` creates the user (role Owner) plus their own company, seeded with the default taxes (VAT 15%, Zero rated, Exempt), a Petty Cash account and the Starter plan. Every tenant query resolves its company from the signed-in user (`App\Support\CurrentCompany`), so companies only ever see their own data. The forgot/reset password pages are still a demo flow (no mail server configured yet).

## Project map

| Area | Where |
| --- | --- |
| Routes | `routes/web.php` (site, legal, auth, `app.` tenant, `admin.` super admin) |
| Controllers | `app/Http/Controllers` (`PageController`, `AuthController`, `App/*`, `Admin/*`) |
| Static demo data | `app/Support/DemoData.php` (swap these arrays for Eloquent queries later) |
| Models | `app/Models` (Plan, Company, Contact, Invoice, Bill, Expense, BankAccount, BankTransaction, JournalEntry, VatReturn, SiteSetting) |
| Migrations + seeders | `database/migrations`, `database/seeders/MizanSeeder.php` |
| Layouts | `resources/views/layouts` (`site`, `app`, `admin`, `auth`) |
| Reusable partials | `resources/views/partials` (site header/footer, app sidebar, admin sidebar, topbar, app footer, mobile bottom bar) |
| Pages | `resources/views/site` (home, features, pricing, VAT guide, accountants, about, contact, support, legal x4), `resources/views/auth` x5, `resources/views/app` (one folder per module), `resources/views/admin` |
| Assets | `public/css/app.css`, `public/js/app.js` |

## House rules for anyone (or any agent) extending this app

1. **Design is locked.** Never introduce new colors, fonts or component styles outside `public/css/app.css`. Reuse the existing classes (`.card`, `.kpi`, `.btn`, `.chip`, `.feat`, `.price`, `.vatbox`, tables `.data`).
2. **No modals for data entry.** Every form is a dedicated view (for example `app/sales/create.blade.php`). Modals are reserved for rare confirmations only.
3. **Every module gets its own views**, and shared chrome (header, sidebar, footer) is only ever edited in `resources/views/partials`.
4. **Header, footer and sidebar are reused** through the layouts. The brand logo is always a link (home on the site, dashboard in the app, admin dashboard in admin).
5. The language switcher (EN / Arabic with RTL) and the theme toggle must keep working on every page; new user-facing strings should get a `data-i18n` key and an Arabic entry in `public/js/app.js`.
6. VAT return is **preparation only**. Never claim direct ZATCA filing; submission stays on the ZATCA portal.

## Adding a new module (example)

1. Add routes in `routes/web.php` under the `app.` or `admin.` group.
2. Add a controller in `app/Http/Controllers/App` or `Admin`.
3. Add views under `resources/views/app/<module>/` (list view + a separate create/edit form view).
4. Add the sidebar link in the matching partial with `request()->routeIs(...)` for the active state.
5. If it needs data, add the table by migration + model + seeder, and mirror the demo rows in `DemoData` until the real queries land.

## Deploy notes

- `vendor/` and `.env` are git-ignored; run `composer install` and create `.env` on every machine.
- The seeded SQLite file itself is not committed; `database/database.sql` is the portable copy of the data.
- For production: set `APP_ENV=production`, `APP_DEBUG=false`, run `php artisan config:cache` and `php artisan view:cache`, and point the web server document root at `public/`.
