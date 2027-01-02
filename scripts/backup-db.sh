#!/usr/bin/env bash
set -euo pipefail

# BarberBook PostgreSQL backup helper.
# Requires DATABASE_URL or standard PGHOST/PGUSER/PGDATABASE env vars.

OUT_DIR="${1:-./backups}"
mkdir -p "$OUT_DIR"
STAMP="$(date -u +%Y%m%dT%H%M%SZ)"
DUMP_FILE="${OUT_DIR}/barberbook_${STAMP}.dump"

echo "Creating compressed PostgreSQL backup at ${DUMP_FILE}..."
pg_dump --format=custom --no-owner --no-privileges --file="$DUMP_FILE" "${DATABASE_URL:?Set DATABASE_URL}"

echo "Backup written: $(du -h "$DUMP_FILE" | cut -f1)"
echo "Verify restore regularly using scripts/restore-drill.sh <dump-file>."
