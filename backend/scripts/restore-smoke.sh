#!/bin/bash
# LOCAL ONLY: creates a separate database; does not overwrite petcare.
set -eu
testdb="petcare_restore_$(date -u +%Y%m%d%H%M%S)"
export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"
mysqldump --single-transaction --no-tablespaces -u root petcare > /tmp/petcare-restore-smoke.sql
mysql -u root -e "CREATE DATABASE \`$testdb\` CHARACTER SET utf8mb4"
mysql -u root "$testdb" < /tmp/petcare-restore-smoke.sql
source_count=$(mysql -N -u root petcare -e 'SELECT COUNT(*) FROM bookings')
restore_count=$(mysql -N -u root "$testdb" -e 'SELECT COUNT(*) FROM bookings')
test "$source_count" = "$restore_count"
echo "Restore verified: database=$testdb bookings=$restore_count"
# This database is exclusively created by this test and has been verified above.
mysql -u root -e "DROP DATABASE \`$testdb\`"
rm -f /tmp/petcare-restore-smoke.sql
