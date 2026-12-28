# Docker deployment

The root `Dockerfile` is based on Taqwa's actual runtime needs. `Dockerfile_Example` is reference material only. One container runs Nginx, PHP 8.4-FPM, one queue worker and one Laravel scheduler under Supervisor. It listens on **HTTP port 80**. Your existing server/proxy terminates HTTPS. The database is an existing external MySQL service; it is not bundled in this image.

## Why these components are included

| Component | Taqwa requirement |
| --- | --- |
| Nginx + PHP-FPM | The selected production HTTP/PHP server for Laravel. The application needs a web server and PHP execution; these two are one suitable implementation. |
| One queue worker | The existing reset-password, membership-approval and receipt notifications implement `ShouldQueue`. |
| Scheduler | `routes/console.php` reconciles payments every five minutes and prunes old failed jobs daily. |
| External MySQL | Stores users, donations, payment records, sessions, queued jobs and cache. No bundled database or Redis service is added. |
| BCMath / PDO MySQL / Mbstring | Exact donation arithmetic, database access and Laravel's string handling. |
| PCNTL / OPcache | Graceful queue shutdown/timeouts and production PHP opcode caching. |
| Supervisor / gosu | Supervise the chosen processes and run application commands as `www-data`. |
| Node / Composer / unzip | Build-stage tools only; they are absent from the runtime image. |

GD, EXIF, Intl and ZIP are not installed: the application stores original image/PDF uploads without processing them and uses no native Intl or ZIP APIs. Image upload validation uses PHP's core file inspection, not GD. Installed dependency platform requirements are checked during the image build. Redis, WebSockets/Pusher, and extra worker processes are not required by the current configuration.

The build uses the committed Composer and npm lockfiles. Composer runs on the same PHP/extensions as the runtime, without ignoring platform requirements. Node 22 builds Vite assets; neither Node, development PHP packages nor a local `.env` is copied into the runtime image. Application source is root-owned; PHP/workers run as `www-data` and can write only runtime storage/cache. Nginx/Supervisor retain their normal root master processes, matching the supplied example.

## Deployment platform settings

| Setting | Value |
| --- | --- |
| Build context | Repository root (`.`) |
| Dockerfile | `Dockerfile` |
| Container HTTP port | `80` |
| Start command | Use the image default |
| Persistent volume | `/var/www/html/storage` |
| Stop/grace period | At least 100 seconds |
| Health check | Built into the image |
| Database | Existing MySQL hostname/service reachable from the container |
| Environment | Runtime variables based on `docker/production.env.example` |

Do not bind-mount the project root or `public/` over the image: that would hide the built vendor directory or Vite assets. Do not persist `bootstrap/cache` across releases; startup rebuilds it from the current code/environment. Persist the complete `storage` directory, including private files, public uploads and any file-backed runtime state. Back up that volume, the database and the stable application key.

## Build

```sh
docker build --pull -t taqwa:production .
```

No build-time secrets or Pusher arguments are needed by this project. Keep `Dockerfile_Example` only as reference; the new Dockerfile uses `npm ci` even though a legacy `yarn.lock` exists.

The image uses maintained version-family tags. Rebuild with `--pull` and rerun dependency/image scans for releases; pin approved image digests in your server's release process if exact reproducibility is required. An x86 server should build natively or use a configured Buildx builder with `--platform linux/amd64`; do not assume an ARM image built on a Mac will run on an x86 host.

## Configure runtime variables

For a Docker management platform, enter variables through its private environment/secrets settings. For the CLI:

```sh
cp docker/production.env.example .env.production
chmod 600 .env.production
```

Edit that private file before running the application. It is excluded from both Git and the Docker build context. The example uses Docker `--env-file` syntax: values are **not quoted**, and spaces in a value are allowed. This differs from the quoted values in the non-Docker `deploy/production.env.example`.

Required deployment values include:

- `APP_URL`: the canonical public HTTPS URL, for example `https://YOUR_DOMAIN` with your real domain. The application accepts that exact hostname in production.
- `APP_KEY`: a stable application key. When moving an existing installation, preserve its current key. For a brand-new installation only, generate one with the command below and store it privately.
- `DB_HOST`, database name, restricted username and password. `127.0.0.1`/`localhost` inside this container refers to the container, not the Docker host or another MySQL container. Use the database service name on a shared Docker network or the actual reachable database hostname. Do not expose MySQL publicly to connect these containers.
- `TRUSTED_PROXIES`: only the actual proxy IP addresses/CIDRs. Configure the proxy to preserve the public `Host` and set `X-Forwarded-Proto: https`. Forwarded host/prefix values are intentionally ignored. Avoid wildcards or unrestricted network ranges. Use a dedicated proxy network if trusting its CIDR.
- Actual SMTP sender/credentials and Texon live API/webhook credentials.
- Secure/encrypted sessions and the database cache/queue settings shown in the example. The image includes PDO MySQL and uses the project's database-backed services. A Redis extension/service is not required by these defaults.

New installation key generation:

```sh
docker run --rm taqwa:production php artisan key:generate --show
```

Copy the result privately into `APP_KEY`; do not regenerate a key for an existing database, encrypted queue or storage. The image never creates or copies a development `.env` and never generates an application key at startup.

## Database initialization and release

Create/use a persistent volume and apply migrations **once per release**, before starting the new web container:

```sh
docker volume create taqwa-storage

docker run --rm \
  --env-file .env.production \
  --mount source=taqwa-storage,target=/var/www/html/storage \
  taqwa:production php artisan migrate --force
```

If your database is another container, add `--network YOUR_DATABASE_NETWORK` to these commands and the web container command, and use its service name as `DB_HOST`. Containers on a platform-managed proxy/database network must also be attached to those networks through the platform.

For a **new database only**, configure unique `ADMIN_EMAIL`, valid `ADMIN_PHONE` and a strong `ADMIN_PASSWORD` of at least sixteen characters, then run:

```sh
docker run --rm \
  --env-file .env.production \
  --mount source=taqwa-storage,target=/var/www/html/storage \
  taqwa:production php artisan db:seed --force
```

Do not reseed an existing installation as an upgrade step. Follow `docs/DEPLOYMENT.md` for existing data, credential rotation, public information and payment acceptance. No migration, seed or financial-data cleanup runs automatically when this container starts.

## Start

If a reverse proxy on the Docker host will connect through a loopback port:

```sh
docker run -d \
  --name taqwa \
  --restart unless-stopped \
  --stop-timeout 100 \
  --env-file .env.production \
  --publish 127.0.0.1:8088:80 \
  --mount source=taqwa-storage,target=/var/www/html/storage \
  taqwa:production
```

Point the HTTPS host proxy to `http://127.0.0.1:8088`. For a proxy running on a shared Docker network, attach the application to that network and proxy to `http://taqwa:80` without publishing the application port publicly. Use the actual proxy IP/CIDR for `TRUSTED_PROXIES`. Do not set trusted proxies broadly just to bypass an incorrect network setup.

Startup creates/checks writable storage directories and builds configuration, route and view caches from runtime variables. Supervisor starts PHP-FPM, Nginx, queue workers and the scheduler. The built public storage symlink points at the persistent upload volume. Application/worker logs go to container stdout/stderr.

This default topology is for **one application container**. Do not horizontally scale it unchanged: each replica would start its own scheduler and one worker. Split the web, worker and scheduler responsibilities or configure a single scheduler owner before scaling.

## Verify

```sh
docker logs --tail 100 taqwa
docker inspect --format '{{.State.Health.Status}}' taqwa
docker exec taqwa supervisorctl -c /etc/supervisor/supervisord.conf status
docker exec --user www-data taqwa php artisan production:check
```

The health check verifies Supervisor process states and Laravel `/up`, supplying the canonical host header. It is a liveness check, not confirmation of working payments, database settlement, mail or backups. A configuration with a wrong database can still boot Laravel; complete the readiness and acceptance checks.

Before public access, resolve the open items in `docs/SECURITY_REVIEW_2026-12-28.md`. In particular, rotate default administrator credentials, publish reviewed contact/legal information, separate sandbox records, test real mail/payment handling and rehearse a backup restore. The existing public launch gate remains configured for 1 January 2027, 00:00 Asia/Dhaka unless deliberately changed.

## Operations

- Rebuild/recreate the container to deploy changed source or runtime environment; OPcache does not watch source files for modifications. Keep the same persistent storage and application key.
- Queue workers restart under Supervisor when they exit. Do not run another host cron scheduler for this application while its container scheduler is enabled.
- Worker timeout is sixty seconds and the example database queue retry interval is ninety seconds. Preserve that ordering if tuning them. Allow the documented stop grace period so running jobs can finish.
- Nginx/PHP both cap request bodies at sixteen MiB. Each identity upload is limited by Laravel to five MiB; news images to four MiB each. A multi-image gallery is still constrained by the total request limit. Tune Nginx, PHP and Laravel limits together.
- Nginx access logs omit query strings/referrers and route reset/payment URLs carefully; review upstream proxy/CDN/WAF/error/APM logging as well.
- Tune PHP-FPM's eight-child limit and the single queue worker to the server's memory/CPU and measured workload. Do not assume a healthy process is proof that all background jobs succeeded.

Official references: [Docker build guidance](https://docs.docker.com/build/building/best-practices/), [official PHP image](https://hub.docker.com/_/php), [Laravel queue supervision](https://laravel.com/docs/12.x/queues#supervisor-configuration).

## Local validation — 28 December 2026

Built successfully with Docker 29.5.2's legacy builder on ARM64. The resolved PHP runtime was 8.4.29; BCMath, PDO MySQL, PCNTL, Mbstring, DOM and cURL were verified. Build-time Nginx and PHP-FPM configuration checks passed.

A disposable, unexposed MySQL 8.4 container and isolated storage/network were used to verify:

- Successful one-off migrations and complete application startup.
- Absence of unused GD/EXIF/Intl/ZIP extensions and Composer/Node/npm/unzip runtime tools.
- Successful Laravel image-upload validation without GD.
- Nginx, PHP-FPM, the queue worker and the scheduler running, with the health check passing.
- HTTP 200 for the home/login/robots routes and all built Vite entry assets.
- Rejection of untrusted hosts, dotfiles and PHP upload paths.
- Absence of local environment files, Git, tests, docs, node_modules and development PHP packages in the runtime image.
- A writable runtime volume/cache with application source protected from the PHP user.
- An uploaded file remaining available after the application container was removed and recreated against the same volume.

All disposable test containers, their database data, volume and network were removed afterward. Existing application data was not used. The server architecture/proxy and real SMTP/payment credentials still require deployment acceptance checks; an amd64 image was not built in this local ARM64 validation.
