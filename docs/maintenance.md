# Maintaining TeamBoard

## Checklist

| How often | Task |
|-----------|------|
| Daily | Back up the database and uploaded files (`scripts/backup.sh`, scheduled, see below) |
| Weekly | Read `storage/logs/laravel.log`: look for `ERROR` lines and repeated `Failed login` / `Login locked out` warnings from the same IP |
| Weekly | Check that the latest backup exists and is not empty |
| Monthly | Test a restore into a spare database (below) |
| Monthly | Update packages: `composer update` and `npm update`, then `php artisan test` and click through the site. Commit the updates on a branch and open a PR. |
| After every update or deployment | `php artisan migrate`, `php artisan optimize:clear`, `php artisan test` |

## Logs

Errors and security events are written to `storage/logs/laravel.log`:

| Log line | Meaning |
|----------|---------|
| `WARNING: Failed login {"email":…,"ip":…}` | Wrong password. Many from one IP means someone is guessing passwords. |
| `WARNING: Login locked out after too many attempts` | 5 wrong passwords in a row; that email + IP is blocked for a minute. |
| `INFO: User logged in` / `User logged out` | Normal activity |
| `INFO: Document uploaded` / `downloaded` / `deleted` | Document activity, with the document and user IDs |
| `ERROR: …` | A bug or a server problem. Users saw the "Something went wrong" page. |

Passwords are never written to the log.

## Backups

A full backup is **two things**: the PostgreSQL database **and** the uploaded files in `storage/app/private`. A database dump alone is not enough, because the documents table only stores the file names.

### Store the password so backups can run unattended

`pg_dump` must not stop to ask for a password. Put it in a pgpass file (one line, format `host:port:database:user:password`):

- Linux: `~/.pgpass`, then `chmod 600 ~/.pgpass`
- Windows: `%APPDATA%\postgresql\pgpass.conf`

```
127.0.0.1:5432:teamboard:postgres:YOUR_PASSWORD
```

### Make a backup

Linux / Git Bash:

```bash
scripts/backup.sh
```

This writes `backups/teamboard_YYYY-MM-DD_HHMM.sql` and `backups/uploads_YYYY-MM-DD_HHMM.tar.gz`, and keeps the 14 most recent of each.

By hand (any system):

```bash
pg_dump -U postgres -d teamboard --no-owner -f backups/teamboard_YYYY-MM-DD.sql
# and copy the folder storage/app/private somewhere safe
```

`backups/` is in `.gitignore`: **database dumps must never go to GitHub** (they contain users' emails and password hashes).

### Schedule it

- **Linux (cron)**: `crontab -e`, then add (daily at 02:00):
  ```
  0 2 * * * cd /var/www/teamboard && scripts/backup.sh >> storage/logs/backup.log 2>&1
  ```
- **Windows (Task Scheduler)**: Create Basic Task → Daily → Start a program → `C:\Program Files\PostgreSQL\16\bin\pg_dump.exe` with arguments
  `-U postgres -d teamboard --no-owner -f C:\xampp\htdocs\teamboard\backups\teamboard.sql`.
  Add a second task that copies `storage\app\private` with `robocopy`.

### Restore

Restore into an **empty** database:

```bash
psql -U postgres -c "DROP DATABASE IF EXISTS teamboard;"     # careful: deletes the current data
psql -U postgres -c "CREATE DATABASE teamboard;"
psql -U postgres -d teamboard -f backups/teamboard_YYYY-MM-DD_HHMM.sql
tar -xzf backups/uploads_YYYY-MM-DD_HHMM.tar.gz -C storage/app      # restores storage/app/private
php artisan optimize:clear
```

To test a backup without touching the real data, restore into a spare database (`CREATE DATABASE teamboard_restore_check;`) and compare row counts.

### Tested

On 8 December 2026, a backup of a seeded database was restored into an empty database (`teamboard_restore_check`). The row counts matched exactly (22 users, 11 announcements, 3 documents, 5 departments), and the archive restored all 3 uploaded files.
