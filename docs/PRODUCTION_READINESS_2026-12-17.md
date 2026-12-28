# Production readiness report — Taqwa Welfare Foundation

> Historical baseline before remediation. See [current remediation status](REMEDIATION_STATUS.md) for the implemented fixes and remaining launch requirements.

Reviewed: 17 December 2026  
Planned public launch: 1 January 2027, Asia/Dhaka  
Decision: **NOT READY for public production launch.**

The existing application has a useful foundation and its current automated tests pass. Payment integration is acknowledged as planned work. There are additional security and reliability issues to fix before public access; adding payment credentials alone will not make this release ready.

This is a local source, configuration and automated execution review. No live server, domain, TLS certificate, production database, external mail delivery or real payment account was supplied or inspected. Findings below distinguish reproduced behavior from risks found in source. Application code and your existing environment settings were not changed.

## Verification results

| Check | Result | Limits |
|---|---|---|
| Existing test suite: `php artisan test --compact` | 251 passed; 1,601 assertions | SQLite in memory; fake/mocked payments and mail |
| Frontend: `npm run build` | Passed | Uses locally installed packages, which differ from npm lockfile |
| Additional isolated audit checks | 5 passed; 21 assertions | Some checks intentionally reproduce unsafe behavior; passing does not mean secure |
| Fresh migrations and full DatabaseSeeder, then 12 public/health endpoints at 2027-01-01 | Passed | Isolated SQLite database; HTTP feature tests, not browser interaction |
| Route and configuration caching | Passed | Alternate files in /tmp; normal application caches not replaced |
| `composer check-platform-reqs --no-dev` | Passed locally | Not a check of the future server; BCMath missing from declared requirements |
| Live Composer advisory lookup against lockfile | Failed security audit | 99 advisory entries across 16 packages; 16 high, 61 medium, 22 low |
| Live npm advisory lookup | Failed security audit | 6 affected packages: 3 critical, 2 high, 1 moderate |

The additional checks reproduced unsigned receipt access, suspended-session access and inconsistent login throttle identifiers. They also checked launch-day month options and annual numbering. Temporary reproduction test: `/tmp/TaqwaReadinessAuditTest.php` (local, not part of the normal suite).

The 12 seeded endpoints were /, /about, /programs, /news, /contact, /donate, /become-a-member, /membership-status, /login, /sitemap.xml, /robots.txt and /up.

## Fix before public launch

### 1. HIGH — Predictable callback URL bypasses receipt access control

Evidence: [PaymentCallbackController.php](../app/Http/Controllers/PaymentCallbackController.php#L24), [routes/web.php](../routes/web.php), [SequentialCodeGenerator.php](../app/Support/SequentialCodeGenerator.php#L16).

The outcome route requires a signature, but an unauthenticated GET to `/donate/payment/{merchant_invoice_number}/callback` generates that signature and redirects to the receipt. Invoice numbers are sequential. The current fake gateway accepts an empty callback as success; even an already-completed transaction produces the signed receipt redirect.

**Reproduced:** direct unsigned receipt access returned 403; visiting the callback without credentials returned a signed link; following that link returned 200 and disclosed the stored payment reference. The current receipt displays amount, fund, payment time and transaction ID. This finding does not claim the displayed page exposes full donor phone/email.

Fix: protect browser returns with an unpredictable checkout state tied to the initiating session/donor, and authenticate gateway callbacks independently. A callback must not issue a private receipt link merely because an invoice exists. Keep receipt authorization separate from payment verification. Test guessed invoices, completed transactions and callback replay.

### 2. HIGH — Production dependency security audit fails

Evidence: [composer.lock](../composer.lock), [package-lock.json](../package-lock.json), [raw PHP audit](audit/composer-audit-2026-12-17.json), [raw npm audit](audit/npm-audit-2026-12-17.json).

Composer reported 99 advisory entries across 16 locked packages. Excluding development-only laravel/pint and symfony/yaml leaves **96 entries across 14 production packages**. Entries may describe overlapping issues and are not 99 proven application exploits.

Affected production packages include Laravel v12.68.0, Guzzle 7.15.5, Symfony HTTP components and Symfony HtmlSanitizer. High-severity reports include crafted-request denial of service and sanitizer memory exhaustion on PHP 8.4+. Actual exploitability varies by configuration and use.

npm reported 6 affected packages. They are classified as development dependencies in the lockfile; that includes build tools and Axios, which this application imports into its browser build. Development classification alone does not establish runtime reachability. Do not expose Vite or the Laravel development server publicly.

Fix: update affected dependencies and lockfiles to patched compatible versions, review advisory applicability, rerun audits and the test/build pipeline. Do not apply an unreviewed major-version upgrade merely to silence an audit.

### 3. HIGH — Suspended accounts retain existing authenticated access

Evidence: [LoginRequest.php](../app/Http/Requests/Auth/LoginRequest.php), [bootstrap/app.php](../bootstrap/app.php), [RedirectIfPasswordChangeRequired.php](../app/Http/Middleware/RedirectIfPasswordChangeRequired.php).

Eligibility is checked when logging in. Subsequent authenticated requests do not recheck active/approved status, and changing user status does not invalidate existing sessions.

**Reproduced:** an authenticated user changed to Suspended could still load /dashboard with HTTP 200. An administrator with unchanged permissions could likewise retain access until session termination.

Fix: enforce eligibility on every authenticated request, invalidate sessions/remember tokens when suspending accounts, and test suspension during an active session.

### 4. HIGH — Administrator seeding can create a known-password account

Evidence: [AdminUserSeeder.php](../database/seeders/AdminUserSeeder.php#L17), [.env.example](../.env.example).

The seeder falls back to a publicly known administrator identity and password and immediately approves the account. It does not require an initial password change. This is a deployment risk, not evidence that a live account currently uses that password. Changing ADMIN_PASSWORD later also does not rotate an existing account because the seeder uses firstOrCreate.

Fix: require explicit unique administrator credentials for production, refuse insecure defaults, force the first password change, and explicitly rotate any account previously created with defaults. Move deployment settings into configuration rather than relying on runtime env() calls after configuration caching. Consider MFA for privileged accounts.

### 5. REQUIRED DEPLOYMENT WORK — Current environment is local

Evidence: local .env values inspected without copying secrets; [.env.example](../.env.example), [config/session.php](../config/session.php), [config/services.php](../config/services.php).

Current settings include APP_ENV=local, APP_DEBUG=true, APP_URL=http://localhost, MAIL_MAILER=log and bKash sandbox configuration. These are normal local settings, but must not be deployed unchanged.

Before launch: use APP_ENV=production, APP_DEBUG=false, the canonical HTTPS APP_URL, SESSION_SECURE_COOKIE=true, a stable private APP_KEY and least-privilege database credentials. Set real mail transport and sender details. Evaluate SESSION_ENCRYPT=true for stored session contents. Keep private environment files outside public access and web root at public/.

Laravel explicitly requires serving public/index.php and disabling production debug output: [Laravel deployment documentation](https://laravel.com/docs/12.x/deployment).

A production web-server configuration, supervised queue workers, backups, monitoring, deployment/rollback instructions and a project-specific runbook were not found in the repository. They may exist outside it and must be verified on the actual host.

### 6. HIGH — Sequential identifiers and payment retries are not safe under concurrent requests

Evidence: [SequentialCodeGenerator.php](../app/Support/SequentialCodeGenerator.php#L16), [RetryDonationPayment.php](../app/Actions/Donations/RetryDonationPayment.php).

The generator reads count()+1 and checks whether a code exists before insertion. Two requests can both choose the same unused code. Unique database indexes prevent duplicate values but can turn one request into an unhandled database error. Membership approval locks a particular application, not the sequence shared across different applications. The existing ConcurrentApprovalTest invokes approvals sequentially for the same application; it does not simulate simultaneous independent writers.

RetryDonationPayment checks state before creating another transaction without locking the donation. Concurrent retries can both create attempts, which matters when a real gateway may charge both.

Fix: allocate sequences atomically or use collision-resistant identifiers with bounded unique-conflict retries. Serialize retry decisions per donation, enforce one active attempt and use gateway idempotency keys. Prove behavior against the production database engine with genuinely concurrent requests.

This is a source-confirmed race risk; it was not reproduced with concurrent production-engine transactions during this review.

## Payment integration — planned work, still a launch gate

Evidence: [AppServiceProvider.php](../app/Providers/AppServiceProvider.php#L33), [FakeBkashGateway.php](../app/Services/Payments/FakeBkashGateway.php), [InitiatesPaymentTransaction.php](../app/Actions/Donations/Concerns/InitiatesPaymentTransaction.php), [DonationController.php](../app/Http/Controllers/DonationController.php), [MemberDonationController.php](../app/Http/Controllers/MemberDonationController.php).

- The binding always falls back to FakeBkashGateway, regardless of driver value. It settles donations without collecting money. Production must refuse fake/unknown gateway configuration.
- A gateway redirect URL is returned by the service but not propagated to the controllers. Replacing only the gateway class will not redirect donors into hosted checkout; controller/action contracts must carry the redirect.
- The homepage quick form records only a pending pledge and returns home. Decide whether this is intentional or should continue into checkout; explain the result clearly.
- Failed/cancelled transactions leave Donation.status as Pending. The admin dashboard searches Donation.status=Failed, so failures generated by this flow do not appear in that failure count/filter. Define donation/transaction reporting semantics.
- Handle gateway timeouts, initiation exceptions, abandoned checkouts, late success, duplicate callbacks, currency and amount verification, transaction-ID reuse, retry races and reconciliation of pending payments.
- The callback accepts POST under ordinary web CSRF middleware. A server-to-server POST callback without a CSRF token needs a deliberately scoped integration design and gateway authentication. Never exempt unrelated donation forms.
- Real sandbox and production smoke payments, receipts and any supported refund process remain untested.

## Other issues and decisions

| Priority | Finding and evidence | Required action |
|---|---|---|
| Medium | Login credentials normalize phone numbers, but the throttle key uses the original identifier. Reproduced different keys for 01712345678 and +8801712345678. See [LoginRequest.php](../app/Http/Requests/Auth/LoginRequest.php#L130). | Normalize throttle identifiers identically and add an IP-wide limit against password spraying. |
| Medium | Donation amount rules use numeric/min:1 with no maximum or decimal precision restriction. Storage is DECIMAL(12,2). See [StorePublicDonationRequest.php](../app/Http/Requests/Public/StorePublicDonationRequest.php), [StoreMemberDonationRequest.php](../app/Http/Requests/StoreMemberDonationRequest.php#L21). | Bound amounts to business/gateway/database limits and accept at most two decimal places; return validation errors rather than overflow or silent rounding. |
| Medium | ProcessPaymentCallback calls bccomp(), but composer.json does not require ext-bcmath. | Declare ext-bcmath and verify it on every server/worker image. Composer platform checks currently cannot catch its absence. |
| Medium | Installed frontend versions differ from package-lock.json: installed Vite 7.3.8 vs locked 7.3.6, Axios 1.22.0 vs 1.20.0 and Trix 2.1.21 vs 2.1.19. An untracked yarn.lock already existed before review. | Choose one package manager, reconcile its lockfile and validate a clean reproducible install/build in CI or staging. This review did not replace node_modules. |
| Medium | Contact messages are stored, but admin Contact Messages links to # and no inbox routes exist. Programs, Settings and Audit Log also have # navigation links. See [admin-navigation.blade.php](../resources/views/layouts/admin-navigation.blade.php). | Implement the launch-required tools or provide a documented operations process and hide unavailable controls. Contact handling needs a working owner/inbox. |
| Launch decision | At 2027-01-01, selectable donation months include 2026-08 through 2026-12. The form also permits months before a member joined. See [StoreMemberDonationRequest.php](../app/Http/Requests/StoreMemberDonationRequest.php#L39). | If contributions begin on launch day, clamp to the launch month and applicable membership start. Otherwise explicitly approve historical contributions. The 2027 number prefix itself passed. |
| Launch decision | No automatic launch-date access gate was found. | Control availability through deployment/maintenance mode if the site must open exactly on 1 January. Dhaka midnight is 31 December 2026 at 18:00 UTC. |
| Medium | Mail uses queued notifications; local mail is logging only. Receipt notifications are scheduled from inside the payment transaction and queue after_commit is false. | Prove SMTP/API delivery with a real supervised worker; dispatch after commit, monitor failures and define retries. With the default same-database queue, insertion is transactional; other queue backends can expose precommit races. |
| Low | public/robots.txt allows all paths, while the controller defines restricted crawl paths and a sitemap. Static-file serving commonly bypasses that controller. | Align static/dynamic robots handling and keep staging unindexed. Robots rules do not authorize access. |
| Content | Seeded About content says details will be added soon, and contact email/phone/address are null. Privacy, terms and donation/refund information pages were not found. | Publish approved organization content, real contact channels and payment/data-handling information before launch. This is a product readiness finding, not a legal compliance certification. |
| Scale | Admin dashboard aggregates many donation rows in PHP on each request. | Measure expected launch traffic/data volumes and move large aggregations into SQL/cache if needed. No load test was performed. |

## What already works in the reviewed scope

The suite covers membership submission/review, login restrictions, password changes/resets, roles/permissions, privilege escalation guards, donation ownership checks, news approval workflows, HTML sanitization and public content visibility. Important controls already exist: hashed passwords, private identity-document storage, CSRF protection, form throttling, authorization policies, signed outcome links, callback amount comparisons and terminal-state duplicate protection.

The signed outcome link protection needs the callback fix above. Passing isolated tests does not establish real gateway, email, browser or production-engine behavior.

## Launch acceptance checklist

- [ ] Fix receipt authorization, active-session suspension, unsafe administrator defaults and concurrent payment/identifier handling.
- [ ] Resolve security advisories or record reviewed, justified exceptions; retain current audit evidence.
- [ ] Complete real payment checkout, authenticated callbacks, idempotency/reconciliation and payment failure reporting.
- [ ] Validate a clean install/build using the selected committed lockfiles.
- [ ] Re-run the suite plus the security reproductions rewritten to assert the corrected behavior.
- [ ] Run migrations, seeders, locking/concurrency checks and backups against the same MySQL version/configuration as production.
- [ ] Set production environment values, HTTPS, public/ document root, restricted filesystem permissions and security headers.
- [ ] Verify SMTP/API mail, approval/reset/receipt delivery, worker supervision and failed-job alerts.
- [ ] Back up database, private uploads and APP_KEY; perform and document a restore and rollback rehearsal.
- [ ] Verify DNS, certificate renewal, uptime/application/database/queue monitoring and alert ownership.
- [ ] Test member/admin/guest journeys in real desktop and mobile browsers in Bangla and English.
- [ ] Approve month/start-date rules, organization content and the operational handling of messages/refunds.
- [ ] Remove or isolate fake payment records and development accounts from the launch database after a reviewed data inventory.
- [ ] Complete staging acceptance before 1 January and a controlled production smoke test at launch.

**Release recommendation:** proceed to a restricted staging deployment after the highest-risk fixes. Public launch requires the above security fixes, completed payment integration and evidence from the actual production environment.

