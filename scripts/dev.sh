#!/usr/bin/env bash
# Lance le serveur Laravel, le worker de file et Vite en parallèle (Ctrl+C arrête tout).
set -euo pipefail
trap 'kill 0' EXIT INT TERM
php artisan serve --host="${HOST:-127.0.0.1}" --port="${PORT:-8000}" &
php artisan queue:listen --tries=1 &
npx vite &
wait
