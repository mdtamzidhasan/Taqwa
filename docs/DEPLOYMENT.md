# Deployment and launch runbook

For a Docker server, use the root `Dockerfile` and [Docker deployment guide](DOCKER_DEPLOYMENT.md). The Nginx/Supervisor examples under `deploy/` are for a host installation; the container uses the matching files under `docker/`.

This release uses Texon Pay hosted checkout through EPS. API contract reviewed from https://pay.texonltd.com/docs on 17 December 2026. The local implementation uses mocked API responses in automated tests; real sandbox and production acceptance are separate release gates.

## Configuration

Use a fully patched PHP 8.4 runtime for the initial production deployment, with BCMath, PDO MySQL, cURL, DOM, Fileinfo, Mbstring, OpenSSL and XML, MySQL with InnoDB, and Node 22 for builds. Composer still resolves against PHP 8.2 for compatibility; this is not the recommended deployment version. PHP 8.2 reaches the end of security support on 31 December 2026 ([PHP support schedule](https://www.php.net/supported-versions.php)). The Nginx example targets PHP 8.4-FPM. Use npm and the committed package-lock.json; the pre-existing yarn.lock is not maintained by this deployment.

Start from deploy/production.env.example and provide the actual HTTPS domain, restricted database account, mail credentials and sender address. Configure secrets privately on the host; never paste keys into source, web pages or support messages. Keep APP_KEY stable and backed up. Generate it only once for a brand-new environment; replacing it breaks encrypted sessions and signed links.

Texon settings:

- PAYMENT_DRIVER=texon
- TEXONPAY_MODE=sandbox with a tx_test_ API key for staging; live with a tx_live_ key for production.
- TEXONPAY_WEBHOOK_SECRET is the secret supplied for your Texon organization, not the API key.
- Register https://YOUR_DOMAIN/payments/texon/webhook with Texon. It must be publicly reachable over HTTPS and bypass interactive authentication/WAF challenges. Only this endpoint is exempt from CSRF; signatures and a five-minute timestamp tolerance are required.
- The application supplies browser return URLs itself. Do not configure a public invoice-only redirect as a receipt endpoint.
- API keys are scoped by organization/mode. The integration checks payment ID, invoice, amount, BDT currency and sandbox/live mode against the stored transaction.
- Checkout hosts are restricted to https://pay.texonltd.com/pay/. The documented EPS banners are bundled locally.

The default contribution start is January 2027 and months before membership approval cannot be selected. Public access opens at 2027-01-01 00:00:00 Asia/Dhaka (2026-12-31 18:00:00 UTC); local/testing bypass the gate. Login, administration, health checks and payment processing remain available before launch. Set LAUNCH_GATE_ENABLED=false only when intentionally opening earlier. No domain or organization contact details were assumed.

## Release process

1. Back up the current database, private/public uploads and APP_KEY. Rehearse restoration on an isolated host. Inventory development users and fake payments before launch; do not delete financial records blindly.
2. Prepare an isolated release directory. Link its .env and storage to persistent locations outside the public root. Web root must be public/. Restrict .env and backups to the application/deployment user, with storage/ and bootstrap/cache writable by the application user. Keep database access private.
3. Run composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader and composer check-platform-reqs --no-dev. Run npm ci and npm run build in the build environment. Never expose npm run dev or php artisan serve publicly.
4. Run php artisan migrate --force. On a NEW database only, configure strong ADMIN_* values and run php artisan db:seed --force. On an existing database run php artisan db:seed --class=PublicInformationSeeder --force to add the information pages without reseeding the administrator. Never use migrate:fresh on a real database.
5. Existing administrators with the old default password must be reset explicitly using the admin reset flow or php artisan admin:rotate-password. Changing ADMIN_PASSWORD does not overwrite existing accounts. New seeded admins must change their password at first login.
6. Run php artisan storage:link if public media is served locally. Private identity documents remain under private storage and must not be copied into public/storage.
7. Configure Nginx/PHP-FPM using deploy/nginx.conf.example and supervised workers using deploy/supervisor.conf.example. Enable the scheduler from deploy/cron.example. Configure log rotation for the worker and scheduler logs. For reverse proxies, set TRUSTED_PROXIES to a comma-separated list of only the actual proxy IP addresses/CIDRs. Leave it empty for direct Nginx/PHP-FPM HTTPS. Verify HTTPS/signed URL generation and client IP rate limits. Wildcards, REMOTE_ADDR and unrestricted CIDRs are not acceptable. Forwarded host/prefix values are ignored. Production and staging accept only the exact hostname in APP_URL, so redirect alternate hostnames at the edge and set the correct Host header in health probes.
8. Run php artisan optimize. Atomically switch the current symlink to the new release, reload PHP-FPM and run php artisan queue:restart. Check /up and the error logs. Background workers must run the same release and environment.
9. In Admin → Settings, provide real contact information, edit About/Privacy/Terms/Refunds in both languages and approve publication. Seeded text describes application behavior and still requires owner review. It is not legal advice or a compliance certification.
10. Run php artisan production:check. It prints pass/fail checks without secret values. Resolve failures and complete the external checks below before launch.

## Local sandbox test

The local .env includes PAYMENT_DRIVER=texon and TEXONPAY_MODE=sandbox. Enter your tx_test_ key as TEXONPAY_API_KEY and your organization's sandbox webhook secret as TEXONPAY_WEBHOOK_SECRET. Run php artisan config:clear after editing them. Set APP_URL to the address at which you open the application.

On the homepage, choose a fund, enter an email or phone and an amount, then click Donate. The application creates a pending donation and redirects directly to Texon checkout. The full donation page and member donation form also open checkout. Choose a sandbox payment method and complete the provider's test flow. The return handler queries Texon before updating the donation or issuing a receipt.

Localhost can exercise the browser-return flow. Automatic webhook delivery requires a publicly reachable HTTPS application URL and registration of /payments/texon/webhook with Texon; use a staging host or your preferred HTTPS tunnel, set APP_URL accordingly and clear the config cache. Keep API keys in .env only. No real sandbox payment has been run without your credentials.

## Payment recovery and refunds

Run php artisan payments:reconcile manually or let the scheduler run it every five minutes. Each run checks at most 100 open payments, querying by the stored payment ID or original order ID after an interrupted create call. It does not initiate charges. Reconciliation failures are logged with local transaction ID and exception class, without bearer tokens or response bodies. Alert on failures, additional_settlement_requires_review events and old initiated/pending payments. Redact checkout state, signed receipt URLs and password-reset tokens/email addresses from reverse-proxy, CDN and web-server logs. The Nginx template disables access logging on checkout-return, outcome and reset-password paths. Apply equivalent rules to CDN/WAF/error/APM logging; a local template cannot configure those external services.

An uncertain create request remains open to prevent a duplicate charge. When the donor presses Continue payment the application first asks Texon for the order, then re-sends the same order_id, which Texon treats as one payment. Never create another payment just because a request timed out. The payer can resume an existing checkout from the private outcome or member history page. Failed/cancelled/expired attempts may create a new invoice only after authoritative verification. An authoritative late success is accepted, with the original attempt kept in the audit history.

For refunds, locate the donor's original transaction in the Texon merchant dashboard, verify the request, and use Texon's supported refund request process (or its documented POST /api/v1/refunds via your authorized finance process). Refund requests are reviewed by Texon finance; requested/approved is not processed. Keep the provider refund reference and communicate status through the contact inbox. The application accepts signed refund events, re-queries the original payment and marks a fully refunded donation as refunded. Partial refund details require finance reconciliation with Texon; donation amounts in this application remain gross historical donation amounts, not a net settlement/accounting ledger. No automatic refund is issued by this application.

## Backup, restore and rollback

Schedule encrypted off-host daily database and upload backups, with more frequent database backups/binlogs if the acceptable data-loss window requires it. Use a dedicated backup identity and a credentials file readable only by that identity; do not put database passwords in command-line arguments. For MySQL use a consistent InnoDB snapshot (mysqldump --single-transaction --routines --triggers --defaults-extra-file placement must follow your installed client's syntax). Back up storage/app, public uploads if outside storage, and APP_KEY securely. Define retention and verify backup completion and off-host delivery.

Restore into a NEW isolated database and storage directory, configure the restored APP_KEY and staging credentials, verify row counts and sample membership/donation/receipt records, and prove private files remain private. Disable outgoing mail and production payment keys during the rehearsal. Record recovery time and the last recoverable backup time. This rehearsal must run on your host; it has not been performed against a production server here.

Rollback by switching current to the preceding compatible release and restarting PHP-FPM/workers. This migration is additive. Keep the new schema for a code rollback; do not drop payment tracking columns or restore an older database after collecting new payments without a reviewed reconciliation plan. If an older release contains a security defect or fake gateway, use maintenance mode rather than restoring public access to it.

## External launch acceptance

- Verify domain/DNS, TLS issuance and renewal, HTTP-to-HTTPS redirection, denied .env/.git access and correct proxy handling.
- Monitor /up externally, database connectivity, 5xx errors, queue depth/age, failed jobs, reconciliation failures, disk space and backup age. Assign an alert recipient. /up alone is an application boot check, not proof of database/queue/payment health.
- Test SMTP delivery for membership approval, password reset and donation receipt, with workers running. Use php artisan queue:failed to inspect failures and queue:retry only after fixing their cause.
- Run the MySQL CI suite and concurrent-request checks on the same database version as production.
- Test actual Texon sandbox success, failure, cancel, expiry, duplicate webhook, browser closure, timeout recovery and refund events. Confirm invalid signatures and stale timestamps fail. Then have Texon enable live mode and complete a small authorized live payment and receipt check.
- Check guest/member/admin journeys on real phones and desktop browsers in Bangla and English, including keyboard navigation and printed receipts. Test expected traffic before broad launch.

The code/configuration can be prepared locally; these checks cannot be certified without access to the actual services and server.


## Security review, 28 December 2026

Read [the security review](SECURITY_REVIEW_2026-12-28.md) and its dated evidence before launch. Deploy the reviewed composer.lock with composer install; do not deploy an older vendor directory. Current scans found no advisories after dependency upgrades, but rerun both package audits at deployment time.

The profile and self-edit admin forms require the current password when changing email or phone. Admin password reset cannot target the acting administrator; use the profile password form for your own password. Delegated account and role management cannot grant or take over permissions the operator does not hold.

Keep a stable, securely backed-up APP_KEY: database notification jobs containing reset tokens and private receipt URLs are now encrypted with it. Deploy code and dependencies together, restart workers and verify a real reset email and receipt. If a queued notification fails after deployment, inspect it through the authorized queue tooling without dumping its decrypted contents into logs or support messages.

Public form timestamps expire after two hours; an old tab must reload before submitting. News gallery uploads are limited to ten raster images (JPEG/PNG/WebP), four MiB each, still subject to the web server's sixteen MiB request limit and PHP upload/post limits. Adjust and test these limits together if the product needs larger galleries.

Laravel 12's published security-support end is 24 February 2027. Plan and test the Laravel 13 upgrade before that date ([framework support policy](https://laravel.com/docs/12.x/releases)). The major upgrade was not bundled into this security patch.
