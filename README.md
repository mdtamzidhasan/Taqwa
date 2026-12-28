# Taqwa Welfare Foundation

Laravel 12 membership and donation platform in Bangla and English. Payments use Texon Pay hosted checkout, powered by EPS.

## Local setup

Requirements: PHP 8.2+ with BCMath and the Laravel extensions, Composer, Node 22+, npm and MySQL/MariaDB.

1. Copy .env.example to .env and set database credentials, a unique ADMIN_PASSWORD of at least 16 characters, ADMIN_EMAIL and ADMIN_PHONE.
2. Run composer install, php artisan key:generate and php artisan migrate --seed.
3. Run npm ci and npm run build.
4. For Texon sandbox checkout configure TEXONPAY_API_KEY, TEXONPAY_WEBHOOK_SECRET and TEXONPAY_MODE=sandbox. The default payment driver is texon. PAYMENT_DRIVER=fake is allowed only in local/testing and never collects money.
5. Start local development with composer run dev. Start a worker/scheduler when exercising queued notifications and payment recovery.

Keep environment files private. The local environment remains independent of deploy/production.env.example.

## Checks

- php artisan test --compact — feature/unit tests, isolated SQLite by default.
- php tests/concurrency.php — disposable SQLite database and simultaneous number allocation/retry checks. With APP_ENV=testing, DB_CONNECTION=mysql and DB_DATABASE=taqwa_test it uses only that explicitly named test database.
- npm ci and npm run build — reproducible frontend installation/build.
- composer audit --locked and npm audit — current dependency advisories.
- php artisan production:check — deployment configuration checks without printing secrets.
- php artisan payments:reconcile — check interrupted/open Texon payment attempts without creating charges.

CI runs the suite on MySQL 8.4 with PHP 8.2 and 8.4. A CI configuration is included; remote CI results are available only after it is run by the repository host.

## Operations

Admin → Contact Messages provides the inbox and handling status. Admin → Settings edits contact details and About/Privacy/Terms/Refunds in both languages, with owner approval. Admin → Audit Log provides activity history. Admin → Programs manages bilingual programs, categories and YouTube videos. Published programs appear on the public site and dashboards. Guests donate with name/phone/amount; signed-in users choose a program and amount using their saved account details. See [programs guide](docs/PROGRAMS.md).

See [deployment and payment runbook](docs/DEPLOYMENT.md) for server setup, launch gating, real payment acceptance, backups, restoration and rollback. See [remediation status](docs/REMEDIATION_STATUS.md) for verification and remaining external release gates.
