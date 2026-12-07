#!/bin/sh
set -e

# Cached at start, not at build, so the config holds the environment variables set in Coolify.
php artisan optimize
php artisan filament:optimize

exec frankenphp run --config /etc/frankenphp/Caddyfile
