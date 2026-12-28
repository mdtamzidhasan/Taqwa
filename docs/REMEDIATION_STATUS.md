# Remediation status

Implementation completed locally on 17 December 2026. **Ready for configured staging acceptance; public production readiness still depends on the external gates below.**

The original [readiness report](PRODUCTION_READINESS_2026-12-17.md) is retained as a historical baseline. [Deployment instructions](DEPLOYMENT.md) describe the new integration and operating procedures.

## Implemented

| Original finding | Resolution |
|---|---|
| Predictable callbacks expose private receipts | Browser returns require an unpredictable checkout state stored as a hash. Verification uses the stored payment reference and authenticated Texon API. Unsigned/wrong-state requests fail. Webhooks return no receipt link. |
| Fake payments in production | Texon is the default driver; fake payments are restricted to local/testing and unknown drivers fail. Historical bKash enum values remain readable. |
| Hosted checkout URL discarded | Homepage/full-form guest and member creation plus payment retry/resume now redirect to the validated Texon checkout URL. |
| Vulnerable dependencies | Updated compatible locked dependencies, pinned previously unbounded direct package families and retained PHP 8.2 compatibility through Composer platform resolution. Final Composer and npm audits report zero advisories. |
| Existing sessions survive suspension | Each request checks account eligibility; status/password updates rotate remember tokens and remove database sessions. Password hash session authentication is enabled. |
| Known seeded administrator password | No deployable default credentials. Explicit secure initial credentials are required, configuration-cache compatible, with first-login password change. Known-default existing accounts are rejected by seeding and flagged by preflight; an interactive rotation command is available. |
| Sequential-code collisions | Database-backed sequence reservation under exclusive row locks/upsert; existing/soft-deleted identifiers are checked; numbering remains annual. |
| Concurrent payment retries | Donation row locking serializes attempt creation; open/uncertain attempts are reused. Local HTTP calls occur outside the lock. Gateway order IDs are idempotent. Settlement references are unique and callback processing is idempotent. |
| Forged payment status/amount | Signed raw-body webhooks with timestamp tolerance plus authenticated API retrieval. Stored order, payment ID, currency, amount and mode are validated. Browser query status is ignored. |
| Interrupted checkouts | Persisted checkout links, resumable private/member pages and scheduled API reconciliation by payment ID or original order ID. Uncertain initiation never creates a second charge automatically. |
| Failure reporting inconsistent | Failed/cancelled outcomes update donation status and admin filters. Pending outcomes remain pending. Authoritative late success is accepted; an additional settlement on an already settled donation creates a critical review alert. |
| Callback POST/CSRF conflict | Separate CSRF-exempt, HMAC-authenticated webhook endpoint; browser return is GET with private state. Ordinary donation forms remain CSRF protected. |
| Weak amount validation | Plain decimal format, two decimal places, minimum 1 BDT and configurable maximum (default 1,000,000 BDT), within storage precision. |
| Undeclared BCMath | Required in composer.json and checked by deployment preflight/platform checks. |
| Login throttle aliases | Canonical phone/email throttle key plus an IP-wide login limit. |
| Frontend installation drift | npm is documented as the selected manager; lockfile updated and verified by a clean npm ci installation/build. Pre-existing untracked yarn.lock was preserved. |
| Missing contact handling | Permission-checked, paginated inbox with escaped messages, status updates and audit entries. |
| Placeholder admin navigation | Settings and audit routes work. Program and category administration, bilingual program cards/details, YouTube videos and program-linked Texon checkout are implemented; see [programs guide](PROGRAMS.md). |
| Prelaunch contribution arrears | Form and dashboard clamp to launch month and membership start. Production public gate opens at midnight Dhaka on 1 January 2027; dates remain configurable. |
| Queued mail before commit | Production database/Redis/other queue connections dispatch after commit. Worker/scheduler configuration examples and mail acceptance instructions included. |
| Robots mismatch and sensitive responses | Matching restrictive static rules and an Nginx example routing robots through Laravel; private authenticated/receipt responses use no-store/noindex; security headers and sensitive-path log exclusions included. |
| Incomplete public information | Editable organization contact/About/Privacy/Terms/Refunds content in both languages. Owner approval recorded in settings and checked by production preflight. |
| Large dashboard queries | Month, fund, yearly and top-donor aggregates moved into SQL; relevant donation indexes added. Strict SQL-mode compatibility checked on MariaDB. |
| Deployment/operations undocumented | Production environment, Nginx, Supervisor and scheduler examples; CI for PHP 8.2/8.4 with MySQL 8.4; preflight, backup/restore, rollback, monitoring and payment/refund runbooks. |

## Verification completed

- Full feature/unit suite: **296 passed, 1,897 assertions** on SQLite, including the homepage checkout, programs and program-image follow-ups.
- Initial remediation suite (before the homepage checkout and programs follow-ups): **274 passed, 1,703 assertions** on an isolated MariaDB 13.0.2 server using InnoDB and strict SQL mode.
- Standalone multi-process checks passed on SQLite and MariaDB: **48 donations received distinct numbers; 6 concurrent retries produced one payment attempt and one receipt**.
- Added regressions cover forged return URLs, missing/stale/invalid webhook signatures, real CSRF enforcement, API amount/currency/order/mode mismatch, duplicate settlement references, webhook replay, network interruption/reconciliation, full refunds, suspension, administrator configuration, amount bounds, launch dates and operations permissions.
- Clean npm installation and production Vite build passed.
- Composer validation and platform requirements passed, including BCMath.
- Route/configuration/view compilation passed.
- Final dependency audits: **zero Composer advisories and zero npm vulnerabilities**. Evidence: [Composer](audit/composer-audit-after-remediation.json), [npm](audit/npm-audit-after-remediation.json).
- PHP formatting and git diff whitespace checks passed.
- No live charges were issued. No existing payment records were deleted. Blank Texon sandbox settings were added to local .env without overwriting existing values; the additive programs migration was subsequently applied to the local project database. The temporary MariaDB instance was stopped after testing.

The included MySQL 8.4/PHP version CI matrix has not been executed on the remote repository. Local MariaDB results do not certify every production MySQL configuration or a specific traffic capacity. Automated HTTP tests do not replace real mobile/desktop browser acceptance.

## Still required from the actual deployment

1. Set the real domain, private Texon API key, organization webhook secret, mode and mail credentials; register /payments/texon/webhook with Texon. No credentials were supplied and none were invented.
2. Apply the additive migration and seed the new public-information pages. Review existing administrator accounts, rotate any old defaults and inventory fake payment/test records before launch. No existing records were deleted.
3. Enter actual public contact details and review both-language public information in Admin → Settings. The user has not yet supplied these organization-specific details.
4. Configure the server, TLS/renewal, restricted database access, trusted proxy settings, filesystem permissions, worker supervision, scheduler, monitoring/alerts and encrypted off-host backups.
5. Complete and document a backup restore/rollback rehearsal on the deployment environment.
6. Verify real mail delivery and Texon sandbox success/failure/cancellation/expiry, signed webhook retries and a finance-approved refund workflow. Obtain live enablement and complete an authorized small live payment before general access.
7. Run browser/device/accessibility acceptance and an expected-traffic load test on staging.

Refund initiation is deliberately an authorized finance operation through Texon, described in the runbook. Full refund payment events update local donation status after API confirmation. Partial refunds require provider/finance reconciliation; displayed donation amounts are gross historical amounts, not a net accounting ledger. An uncertain create returning persistent 404 likewise needs operator/provider investigation before opening a new attempt.

MFA is recommended additional administrator hardening; this change does not add a second-factor provider.

