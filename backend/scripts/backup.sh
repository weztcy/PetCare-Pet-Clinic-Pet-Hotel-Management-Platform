#!/bin/bash
set -eu
while true; do
  name="/backups/petcare-$(date -u +%Y%m%d-%H%M%S).sql"
  if mysqldump --single-transaction --no-tablespaces --skip-lock-tables -h mysql -u petcare petcare > "$name.tmp"; then
    mv "$name.tmp" "$name"
    find /backups -maxdepth 1 -type f -name 'petcare-*.sql' -mtime +7 -delete
    echo "Backup complete: $name"
  else
    echo 'Backup failed' >&2
    rm -f "$name.tmp"
  fi
  sleep 86400
done
