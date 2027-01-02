#!/usr/bin/env bash
set -euo pipefail

# BarberBook non-destructive restore drill against a temporary database.
# Never run against your live production database!

DUMP_FILE="${1:?Usage: restore-drill.sh <path-to-dump-file>}"
DRILL_DB_URL="${DRILL_DATABASE_URL:?Set DRILL_DATABASE_URL pointing to a disposable database}"

echo "Restoring ${DUMP_FILE} into disposable drill database..."
pg_restore --clean --if-exists --no-owner --no-privileges --dbname="$DRILL_DB_URL" "$DUMP_FILE"

echo "Running integrity sanity checks..."
psql "$DRILL_DB_URL" -v ON_ERROR_STOP=1 -c "
  SELECT 'shops' AS table_name, count(*) AS rows FROM shops
  UNION ALL SELECT 'bookings', count(*) FROM bookings
  UNION ALL SELECT 'payments', count(*) FROM payments
  UNION ALL SELECT 'deposit_ledger_entries', count(*) FROM deposit_ledger_entries;
"
psql "$DRILL_DB_URL" -v ON_ERROR_STOP=1 -c "
  SELECT conname FROM pg_constraint WHERE conname = 'bookings_no_chair_overlap';
"

echo "Restore drill completed successfully."
