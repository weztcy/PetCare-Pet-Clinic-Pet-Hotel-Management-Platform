#!/bin/sh
set -eu
php spark migrate --all
if [ "${SEED_DEMO:-false}" = "true" ]; then php spark db:seed DemoSeeder; php spark db:seed DemoExtrasSeeder; fi
exec "$@"
