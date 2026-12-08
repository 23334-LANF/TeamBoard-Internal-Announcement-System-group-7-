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
- Composer, Node.js and npm, Git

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

Test accounts will be listed here once login and roles are merged.

## Working on the project

- Never commit to `main`. Work on your own branch and open a pull request into `main`.
- Start each session with `git checkout main && git pull origin main`, then `git checkout <your-branch> && git merge main`.
- Commit messages use `type(scope): message`. Types: feat, fix, docs, test, chore, refactor.
- Every pull request needs one approving review before it is merged.
- Never commit `.env`, passwords, `vendor/`, `node_modules/` or uploaded files.
- Never edit a migration that is already on `main`. Create a new migration instead.
