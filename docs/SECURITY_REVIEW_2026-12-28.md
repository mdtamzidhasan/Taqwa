# Production security review — 28 December 2026

**Release decision: not ready for public production access until the configuration and operational gates below are completed.** Verified application defects were fixed in this working tree. No deployment was performed, no real payment was initiated, and no existing user password or financial record was changed by this review.

## Scope and limits

Reviewed the current Laravel application, authentication/account recovery, profile updates, role/permission management, public forms, news rendering/uploads, payment initiation/callback/retry paths, notification queues, HTTP middleware, dependency locks, Nginx/Supervisor examples and production-readiness command. Dependency advisories were queried online on the review date. Tests used PHP 8.4.28, SQLite and a disposable local MySQL 9.7.4 database. The production host, DNS/CDN, TLS, mail provider, live payment account and backups were not accessible for verification.

This is a code/configuration review with regression tests, not a guarantee that the system has no vulnerabilities or a penetration-test certification. Package audits report known advisories at the time queried; they do not establish exploitability of every advisory or absence of future vulnerabilities.

## Findings and remediation

Severity describes the pre-fix issue in this application or the upstream advisory rating. “Fixed” means the change exists locally and passed the stated tests; it must still be deployed.

| Finding | Severity | Result |
| --- | --- | --- |
| A delegated `user.update` operator could reset a protected administrator's password through the admin reset action; ordinary higher-permission accounts could also be taken over via account edits/reset. | High | **Fixed.** The reset action now enforces the target-user policy. Target permissions must be within the actor's scope, and protected roles remain protected. Self-reset through the administrative action is rejected; self-service password changes require the current password. |
| Role assignment allowed granting non-protected roles with permissions the operator did not hold. Omitting existing protected roles could remove them. Reserved role names could be created when absent. | High | **Fixed.** Role assignments check permission scope and existing roles, protected accounts reject unauthorized direct-permission changes, and privileged role names are reserved before persistence. Invalid arrays now produce validation errors. |
| A news title containing an HTML script terminator could escape its raw JSON-LD script element. Older stored article HTML relied entirely on the sanitizer available at write time. | High | **Fixed.** JSON-LD uses HTML-safe JSON encoding. News HTML is also sanitized immediately before rendering with the updated sanitizer dependency. Regression tests cover both paths. |
| Profile login/recovery contacts could be changed without confirming the current password. The administrative self-edit/reset endpoints could otherwise bypass a profile-only restriction. | Medium | **Fixed.** Changing email/phone requires the current password in profile and admin self-edit forms. Admin self-reset is blocked. Password input is excluded from account/profile persistence. Normal profile edits do not require a password. |
| Forgot-password responses distinguished missing accounts and recent reset requests; reset-related routes lacked an explicit IP limit. | Medium | **Fixed.** Known, unknown and recently requested accounts receive the same response message. Per-IP reset email limits and limits on reset/confirmation/password/profile mutation routes were added. Exact timing indistinguishability has not been established. |
| Reset tokens and private receipt URLs could be stored in plaintext notification queue payloads. Sensitive pages could send same-origin referrers, and the Nginx example logged reset URLs. | Medium | **Fixed.** These notification jobs are encrypted using Laravel's supported queue encryption. Sensitive pages disable referrers and caching. Reset URLs are excluded from Nginx access logs; payment-return/outcome exclusions remain. CDN, WAF, error and APM log configuration still needs host-specific review. |
| Production did not explicitly restrict request hostnames, and proxy trust configuration was not exposed through deployment settings. | Medium | **Fixed.** Staging/production trust the exact `APP_URL` hostname. `TRUSTED_PROXIES` accepts explicit deployment-controlled IPs/CIDRs; forwarded host/prefix headers are not trusted. Host and proxy behavior has regression coverage. |
| Several public forms could fail with server errors on array-shaped values. Membership text/contribution fields, news body sizes and gallery count were insufficiently bounded. Bot form timestamps did not expire. | Low / hardening | **Fixed.** Scalar-aware normalization, integer ID validation and safe validation callbacks were added. Text, contribution and gallery limits were added. Galleries accept at most ten JPEG/PNG/WebP images, four MiB each. Bot timestamps are bounded to two hours and checked before oversized-token processing. Edge/PHP request-size limits remain necessary. |
| PHP dependencies had seven reported advisories across four packages. | Two high, four medium, one low | **Fixed by compatible updates.** Versions and scan evidence below. |
| Local settings/data fail production checks, including a known-default administrator password. | **Launch blocker** | **Open.** Resolve on the actual production environment. Existing credentials and records were deliberately left unchanged. |

## Dependency evidence

The initial Composer audit reported seven advisories. Both the initial and final reports are retained; no advisory ignore rules or security-blocking overrides were added.

| Package | Before | After |
| --- | --- | --- |
| `egulias/email-validator` | 4.0.5 | 4.0.7 |
| `league/commonmark` | 2.10.14 | 2.12.0 |
| `masterminds/html5` | 2.13.0 | 2.14.0 |
| `nesbot/carbon` | 3.15.2 | 3.17.0 |
| `nette/utils` — compatible transitive update | 4.1.6 | 4.1.7 |

The installed Laravel framework remains 12.77.0. Final `composer audit --locked` reported no advisories or abandoned packages; `npm audit` reported zero known advisories. This does not imply that every original advisory was reachable in this application.

Evidence: [initial PHP audit](audit/2026-12-28/composer-audit.json), [final PHP audit](audit/2026-12-28/composer-audit-after.json), [npm audit](audit/2026-12-28/npm-audit.json).

Primary advisory sources include [email validation](https://github.com/egulias/EmailValidator/security/advisories/GHSA-gqww-hx7q-rvqm), [HTML parser](https://github.com/Masterminds/html5-php/security/advisories/GHSA-qx53-78cf-2vg2), [Carbon](https://github.com/CarbonPHP/carbon/security/advisories/GHSA-5cvh-686p-h46c) and [CommonMark](https://github.com/thephpleague/commonmark/security/advisories/GHSA-5gh6-chcf-gvwv). Upstream pages may be updated or temporarily lag package metadata; the retained Composer reports record the actual scan results.

## Verification completed

- Full SQLite suite: **329 passed, 2,175 assertions**. [Output](audit/2026-12-28/sqlite-tests.txt).
- Full MySQL 9.7.4 suite: **329 passed, 2,175 assertions**. A uniquely named disposable database was created and removed; application data was not used as test fixtures. [Output](audit/2026-12-28/mysql-tests.txt).
- Concurrency: **48 donations received distinct numbers; six concurrent retries created one payment and one receipt**. This separate concurrency run used a disposable SQLite database. [Output](audit/2026-12-28/concurrency.txt).
- `npm run build`, `composer validate --strict`, `composer check-platform-reqs --no-dev`, Pint on changed PHP files, and `git diff --check` passed.
- Configuration and route cache builds passed using a private temporary cache directory, removed afterward. Live development configuration was not cached or converted to production. [Output](audit/2026-12-28/cache-build.json).
- Focused credential-pattern scan found no matches in tracked files or 855 reachable historical text blobs. Sensitive filename history had no matches. This scan cannot detect every secret format, unreachable/deleted history or credentials held outside Git. [Scope/results](audit/2026-12-28/secret-scan.json).
- Production-readiness checks ran read-only against the local environment. The failures below are intentional release gates, not proof that a production server is already misconfigured. [Results](audit/2026-12-28/local-production-check.txt).

Existing automated coverage also exercises donation ownership, invalid/stale webhook authentication, provider amount/currency/mode/identity matching, duplicate callbacks, published-content access and account suspension. No live provider charge, payment refund or external attack/load test was performed.

## Required before launch

1. **Administrator credentials.** The local database contains an administrator matching the application's known legacy default password. Do not copy this credential into production. Rotate existing administrator credentials through the approved flow or `php artisan admin:rotate-password owner@YOUR_DOMAIN` using the actual administrator email; the command prompts privately. Changing `ADMIN_PASSWORD` does not rotate existing users. Verify an approved active administrator can log in and complete any forced password change. Never post the password in chat or put it in a shell command.
2. **Production configuration.** Start from `deploy/production.env.example` on the server. Set `APP_ENV=production`, `APP_DEBUG=false`, a real canonical HTTPS `APP_URL`, secure/encrypted sessions, persistent cache/queue and actual SMTP/payment credentials. Use a stable, securely backed-up `APP_KEY`; never regenerate an existing production key as a routine deployment step. Remove `public/hot`, build assets, apply migrations, cache configuration/routes and restart workers. The local report currently fails environment/debug/URL/cache/session/mail/live-payment checks.
3. **Separate test and live data.** The local database contains Texon sandbox records. Use a clean production database if appropriate, or perform a documented, reconciled migration that keeps sandbox activity separate. Do not automatically delete donations, settlements or receipts to make a checker pass. No data cleanup was performed here.
4. **Contact and public information.** Configure real contact email, phone and address. Review/publish About, Privacy, Terms and Refunds in both languages and approve the content in Settings. The local completeness/publication/approval checks currently fail. Legal review is the owner's responsibility.
5. **Host security and recovery.** Serve only `public/` through HTTPS. Deny dotfiles and executable uploads; use a restricted database account and file permissions. Configure actual trusted proxies, firewall/TLS renewal, private storage, workers, scheduler, log redaction, monitoring and encrypted off-host backups. Rehearse a restore. Nginx is not installed in this review environment, so its example was reviewed statically, not validated with `nginx -t` or exercised as a live reverse proxy.
6. **Payment and email acceptance.** On staging, verify the full Texon flow, timeout reconciliation, duplicate delivery, cancellation and refund handling using provider-approved sandbox cases. Confirm the live account/webhook configuration and complete a small authorized live payment before broad release. Confirm actual reset, approval and receipt email delivery with workers running. These service credentials/connectivity tests were not performed in this review.
7. **Launch timing.** The existing production gate defaults to **1 January 2027, 00:00 Asia/Dhaka**. Confirm that schedule or intentionally configure an earlier release; the gate was not disabled by this review.
8. **Runtime lifecycle.** Use fully patched PHP 8.4 for the initial deployment. PHP 8.2 loses security support on 31 December 2026; PHP 8.4 remains under security support through 31 December 2028. Laravel 12 security support ends 24 February 2027, so schedule and test a Laravel 13 upgrade before that date. These dates come from the [PHP support schedule](https://www.php.net/supported-versions.php) and [Laravel support policy](https://laravel.com/docs/12.x/releases). No major framework upgrade was included here.

Run this on the configured production release and resolve every failure:

```sh
php artisan production:check
```

A passing command is necessary for this deployment checklist, but it cannot prove working SMTP, live payment settlement, proxy correctness, backups or operational monitoring. Complete those checks separately and record the evidence.

## Further improvements

- Add administrator MFA or an identity-aware access layer, and restrict administrator entry by VPN/IP where operationally practical. Native MFA was not added in this patch.
- Roll out a stricter script CSP after adapting/testing Alpine and rich-text editor behavior. The current policy constrains framing, base URLs, objects and form destinations; it is not a full script allow-list.
- Guest receipt URLs remain long-lived bearer links by current product design. Anyone who obtains one can view its receipt. Referrer/cache/log protections were improved; consider expiration and an authenticated recovery path if a different privacy policy is required.
- Recheck dependencies on every release and monitor the existing CI audit gates. Ensure user-data retention and access policies cover identity details, emergency contacts, audit logs and backups.
- Run production-representative load tests and the MySQL CI matrix on the selected host/database version. Local MySQL 9.7.4 results are not a substitute for testing a host using a different MySQL release.

Reference guidance: [Laravel deployment](https://laravel.com/docs/12.x/deployment), [OWASP Laravel](https://cheatsheetseries.owasp.org/cheatsheets/Laravel_Cheat_Sheet.html), [OWASP password recovery](https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html).
