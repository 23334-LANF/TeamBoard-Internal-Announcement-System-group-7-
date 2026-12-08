#!/usr/bin/env bash
# TeamBoard backup: database dump + uploaded files.
# Usage:  scripts/backup.sh            (run from the project folder)
# Needs:  pg_dump on the PATH and the password in ~/.pgpass (see docs/maintenance.md)
set -euo pipefail

cd "$(dirname "$0")/.."

# Read the database settings from .env
DB_HOST=$(grep -E '^DB_HOST=' .env | cut -d= -f2-)
DB_PORT=$(grep -E '^DB_PORT=' .env | cut -d= -f2-)
DB_DATABASE=$(grep -E '^DB_DATABASE=' .env | cut -d= -f2-)
DB_USERNAME=$(grep -E '^DB_USERNAME=' .env | cut -d= -f2-)

STAMP=$(date +%Y-%m-%d_%H%M)
mkdir -p backups

pg_dump -h "${DB_HOST:-127.0.0.1}" -p "${DB_PORT:-5432}" -U "${DB_USERNAME:-postgres}" -d "$DB_DATABASE" \
    --no-owner -f "backups/teamboard_${STAMP}.sql"

tar -czf "backups/uploads_${STAMP}.tar.gz" -C storage/app private

# Keep the 14 most recent backups of each kind
ls -1t backups/teamboard_*.sql 2>/dev/null | tail -n +15 | xargs -r rm --
ls -1t backups/uploads_*.tar.gz 2>/dev/null | tail -n +15 | xargs -r rm --

echo "Backup written: backups/teamboard_${STAMP}.sql and backups/uploads_${STAMP}.tar.gz"
