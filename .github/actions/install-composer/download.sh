#!/usr/bin/env bash
set -euo pipefail

log=$(mktemp)
trap 'rm -f -- "$log"' EXIT

# Keep retries away from application scripts. Stagger the matrix jobs so
# they don't all hit the same GitHub download endpoint again at once.
for delay in 0 30 90; do
    if (( delay > 0 )); then
        wait_seconds=$((delay + RANDOM % 11))
        echo "::warning::Composer download throttled (HTTP 429). Retrying in $wait_seconds seconds."
        sleep "$wait_seconds"
    fi

    if composer install --download-only --no-scripts --no-ansi --no-interaction --no-progress --prefer-dist >"$log" 2>&1; then
        exit 0
    else
        status=$?
    fi

    cat "$log" >&2
    if [[ $status != 100 ]] || ! grep -Eq 'HTTP/[0-9.]+ 429([^0-9]|$)' "$log"; then
        exit "$status"
    fi
done

exit "$status"
