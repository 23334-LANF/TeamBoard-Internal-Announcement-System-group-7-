# TeamBoard

A lightweight company intranet built for the CENP6310 Intranet Systems Development group project.
Employees log in to browse the staff directory, read and post announcements, and share documents.

**Stack:** Laravel (PHP 8.2+), PostgreSQL, Blade + Vite, Git/GitHub.

## Team

| Name | Role | Branch | Owns |
|------|------|--------|------|
|  | Member 1: Team Lead, Setup and Login | `feature/auth` | Repo, layout, login, roles, dashboard, merging |
|  | Member 2: Employee Directory | `feature/employee-directory` | Departments, profiles, search |
|  | Member 3: Announcements | `feature/announcements` | Notice board, pinning, permissions |
|  | Member 4: Document Sharing | `feature/documents` | Upload, download, file validation |
|  | Member 5: Security, Testing and Deployment | `feature/security`, `feature/tests`, `docs/deployment` | Hardening, pen test, tests, CI, docs |

## Requirements

- PHP 8.2 or newer with the `pdo_pgsql` and `pgsql` extensions enabled (check with `php -m`)
- PostgreSQL 15 or newer
- Composer, Node.js 20.19 or newer (Vite 8 does not run on Node 18) and npm, Git
- **File uploads up to 10 MB:** PHP's default limit is 2 MB. In `php.ini` set `upload_max_filesize = 10M` and `post_max_size = 12M`, then restart Apache or `php artisan serve`. Find the file with `php --ini`.

## Setup

```bash
git clone https://github.com/23334-LANF/TeamBoard-Internal-Announcement-System-group-7-.git teamboard
cd teamboard
composer install
cp .env.example .env          # Windows Command Prompt: copy .env.example .env
php artisan key:generate
```

Create an empty PostgreSQL database called `teamboard` (in pgAdmin, or in a terminal):

```bash
psql -U postgres -c "CREATE DATABASE teamboard;"
```

Then open `.env` and set `DB_PASSWORD` to the password you chose when installing PostgreSQL. The other database settings are already filled in:

```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=teamboard
DB_USERNAME=postgres
DB_PASSWORD=
```

Finish the setup:

```bash
php artisan migrate --seed
npm install
npm run dev          # terminal 1, leave it running
php artisan serve    # terminal 2, then open http://127.0.0.1:8000
```

## Test accounts

After `php artisan migrate --seed` you can log in with:

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@teamboard.test` | `password` |
| Employee | `employee@teamboard.test` | `password` |

These are for local development only. New accounts made through **Register** are always employees.

## Roles

- Every user has a `role` column: `employee` (default) or `admin`.
- Check it in code with `$user->isAdmin()`, or in Blade with `@if (auth()->user()->isAdmin())`.
- Protect admin-only routes with the `admin` middleware: `Route::middleware(['auth', 'admin'])->group(...)`.
- In tests, make an admin with `User::factory()->admin()->create()`.

## Running the tests

Tests use a separate database, `teamboard_test`, because each test wipes it. Never point tests at `teamboard`.

```bash
psql -U postgres -c "CREATE DATABASE teamboard_test;"   # once
npm run build                                            # once; page tests need the built assets
php artisan test
```

GitHub Actions runs the same tests on every pull request (`.github/workflows/tests.yml`).

## Backups

```bash
scripts/backup.sh     # database dump + uploaded files into backups/ (not committed)
```

See [docs/maintenance.md](docs/maintenance.md) for scheduling and restoring.

## Documentation

- [Deployment guide](docs/deployment.md): Apache virtual host, `.env` for development vs production, folder permissions
- [Maintenance](docs/maintenance.md): logs, backups, restore, updates
- [Security report](docs/security-report.md): pen test results and fixes
- [Contributing](CONTRIBUTING.md): Git rules, review ring, commit messages

## Working on the project

- Never commit to `main`. Work on your own branch and open a pull request into `main`.
- Start each session with `git checkout main && git pull origin main`, then `git checkout <your-branch> && git merge main`.
- Commit messages use `type(scope): message`. Types: feat, fix, docs, test, chore, refactor.
- Every pull request needs one approving review before it is merged.
- Never commit `.env`, passwords, `vendor/`, `node_modules/` or uploaded files.
- Never edit a migration that is already on `main`. Create a new migration instead.
