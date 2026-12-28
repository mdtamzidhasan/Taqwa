#!/bin/sh
set -eu

states="$(supervisorctl -c /etc/supervisor/supervisord.conf status)" || exit 1
printf '%s\n' "$states" | awk 'NF && $2 != "RUNNING" { failed = 1 } END { exit failed }'

# Laravel trusts the canonical host in production; do not probe with Host: localhost.
host="$(php -r 'echo parse_url(getenv("APP_URL") ?: "", PHP_URL_HOST) ?: "localhost";')"
curl --fail --silent --show-error --max-time 5 \
    --header "Host: $host" http://127.0.0.1/up > /dev/null
