# TripLedger

Shared expenses for group trips: record who paid, split it the way you agreed, and settle up.

Laravel 13 · PHP 8.4 · MySQL / MariaDB · Blade, Alpine.js and Tailwind CSS. There is no queue worker, Redis or Node process to run in production, so it fits shared hosting.

## Run it locally

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed      # tables and the default categories
npm run build
php artisan serve
```

`composer dev` starts the server, the log viewer and Vite together. Mail is written to `storage/logs/laravel.log` unless you configure SMTP.

```bash
php vendor/bin/phpunit          # in-memory SQLite
DB_CONNECTION=mysql DB_DATABASE=tripledger_test php vendor/bin/phpunit
```

## Where things are

Each feature is a module under `Modules/` with its own routes, controllers, models and views.

| Module | Contains |
|---|---|
| `Core` | Money, splits, the settlement engine, the activity log, emails |
| `Trip` | Trips, the trip page and its tabs, itinerary, join codes, guest view, PDF |
| `Expense` | Expenses, approval, filters shared by every table, CSV export |
| `Member` | The people list and profiles, who is on a trip, invites, car groups |
| `Settlement` | Payment plans and recorded payments |
| `Report` | Cross-trip summary and the trip report |
| `Dashboard` | Dashboard and activity feed |

Shared interface pieces live in `resources/views/components/ui`. Colours, type and component classes are defined once, in `tailwind.config.js` and `resources/css/app.css`.

## People

Everybody is one row in `people`, whether or not they have an account. `trip_members` says who is on which trip and points to that row (`person_id`), so amounts can be added up per person.

- Adding a name to a trip reuses the organiser's existing person or saves a new one (`Modules\Member\Services\PeopleDirectory`).
- When somebody accepts an invite, their guest record is joined with their account. Nobody gets access to a trip without accepting.
- Details are visible to whoever added the person and to organisers of their trips. Account holders manage their own.
- Amounts per person come from the trip balances (`PersonLedger`), so a profile and a trip can never disagree.
- Statements (`PersonStatement`) list every expense a person paid for or shares in and every payment, then check that those lines add up to the trip ledger. They are downloaded as PDF or spreadsheet from a trip (one person) or from a person's page (all trips together).

## Security and data safety

- Two-step sign-in with an authenticator app (`App\Support\TwoFactor`): codes work once, recovery codes are single use, and both are stored encrypted. `php artisan ledger:two-factor-off {account}` turns it off for someone who lost their phone and codes.
- Account settings list signed-in devices and can sign out all the others. Changing the password does the same.
- New passwords need at least 8 characters with letters and numbers.
- Receipts (`Modules\Expense\Support\Receipts`) live on the private disk and are served only to people who can see the expense. Photos are shrunk in the browser first, which drops their location data. Replaced receipts are kept.
- Migrations only add. Deploys back up the database, count the rows in every table before and after migrating, and stop if any table lost rows (`ledger:counts`).

## Sharing and collaborating

- The payment list, reminders and the invite link can be sent on WhatsApp (`App\Support\WhatsApp`); nothing is sent until the user taps send.
- Expenses take comments from anyone on the trip who can see them.
- An expense can be paid in another currency (`Modules\Core\Support\Currencies`). The server converts it to rupees at the rate entered, once, and only the rupee amount is used for shares and balances.
- "Plan again" starts a new trip with an earlier trip's people. New accounts can try a sample trip (`Modules\Trip\Services\SampleTrip`), which is left out of the owner console and takes its made-up people with it when deleted.

## Owner console

`/admin` shows sign-ups, activity, money tracked, backups and server health, as counts only. Set the account numbers that may open it in `.env`: `ADMIN_USER_IDS=2`.

## Look and motion

- Headings and large amounts use Anek Latin, subset to 35 KB in `resources/fonts`. Text uses Geist.
- `App\Support\TripScene` draws the cover of each trip as SVG from its type and ID. There are no image files.
- Pages animate with cross-document view transitions. Two elements with the same `view-transition-name` on one page cancel the animation, so names carry IDs (`trip-12`, `person-7`).
- Everything respects the reduced motion setting of the device.

## How the money works

These rules are covered by `tests/Feature/ExpenseTest.php` and `tests/Feature/SettlementTest.php`.

- Arithmetic is done in whole paise (`Modules\Core\Support\Money`). Left-over paise are handed out one at a time, so shares always add up to the expense.
- An expense counts once it is approved and is not personal. The organiser's own expenses are approved immediately.
- **Balance = paid − share + payments sent − payments received.** On every trip the balances add up to zero.
- A settlement plan is a list of payments that clears those balances. After it is created it follows every change to the expenses, and recorded payments are never altered.
- Deactivating someone leaves them out of new expenses. What they already owe stays.

## Deploying to Hostinger

Every push to `main` runs the tests and then deploys through `.github/workflows/deploy.yml`:

```
/home/<user>/tripledger                  Laravel, outside the web root
/home/<user>/domains/<site>/public_html  contents of public/ with deploy/public_html-index.php as index.php
```

The address is set at the top of the workflow. To move the app, point the new domain at an empty folder, wait until it has HTTPS, then set `PUBLIC_DIR` and `SITE_URL` to the new place and `OLD_PUBLIC_DIR` and `OLD_SITE_URL` to the previous one. The old address keeps working until the new one passes its checks, and then forwards to it.

`deploy/post-deploy.sh` then backs up the database, runs migrations and rebuilds the caches. The workflow fails if the live site does not load its CSS and JavaScript.

It needs these repository secrets: `HOSTINGER_SSH_HOST`, `HOSTINGER_SSH_USER`, `HOSTINGER_SSH_KEY`, and `HOSTINGER_SSH_KEY_PASSPHRASE` if the key has one.

On a new server, create `tripledger/.env` by hand. These values matter in production:

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain
DB_CONNECTION=mysql
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=sync
MAIL_MAILER=smtp
```

After the first deploy, add the default categories once with `php artisan db:seed --force`.

### Importing old trips

`php artisan ledger:import trips.json` adds finished trips with their people, expenses and payments. The file also says what each trip should add up to, and nothing is saved unless all of it matches. Trips that already exist are skipped, and `--check` tries everything without saving. `tests/Feature/ImportTripsTest.php` shows the format.

To run it on the server, store the file as a secret, start the "Import trips" workflow with `check` and then `import`, and delete the secret:

```bash
gzip -c trips.json | base64 -w0 | gh secret set TRIP_IMPORT
```

If imported trips were paid back long ago, `php artisan ledger:settle 1,2,3` records every open payment on them as paid. The "Settle trips" workflow runs it on the server. A payment can be reversed on the trip's Settlement tab.

### Backups

`php artisan ledger:backup` writes a compressed dump to `storage/app/private/backups` and keeps them for thirty days, and always the last ten. A dump that did not finish counts as failed. It runs every night: the "Nightly backup" workflow starts it over SSH, because the host does not allow cron jobs over SSH. (If you add a cron job for `php artisan schedule:run` in hPanel, the scheduler does the same.) To restore one:

```bash
gunzip < tripledger-YYYYMMDD-HHMMSS.sql.gz | mysql -u USER -p DATABASE
```
