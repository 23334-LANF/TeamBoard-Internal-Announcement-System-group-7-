# Contributing to TeamBoard

These are the team rules from the project guide. Every member follows them.

## Branches and pull requests
- **Never commit or push directly to `main`.** `main` is protected: it needs a pull request and one approving review.
- Work on your own branch: `feature/auth`, `feature/employee-directory`, `feature/announcements`, `feature/documents`, `feature/security`, `feature/tests`, `docs/deployment`.
- Open small pull requests as you finish each stage. Small PRs are easier to review.
- Put `Closes #<issue number>` in the PR description so the issue closes when it is merged.
- Fill in the PR template: what changed, how to test, screenshots, checklist.

## Daily routine
```bash
git checkout main
git pull origin main                 # start with the latest code
git checkout feature/<your-feature>  # first time: git checkout -b feature/<your-feature>
git merge main                       # bring in teammates' merged work
# ... write code, test it in the browser ...
git status                           # .env, vendor/, node_modules/ must NOT be listed
git add .
git commit -m "feat(scope): short message"
git push -u origin feature/<your-feature>
```

## Commit messages
Format: `type(scope): message`, for example `feat(directory): add search by name`.
Types: `feat`, `fix`, `docs`, `test`, `chore`, `refactor`.
Commit small and often: at least one commit every working session.

## Review ring
| PR author | Reviewer |
|-----------|----------|
| Member 1 | Member 2 |
| Member 2 | Member 3 |
| Member 3 | Member 4 |
| Member 4 | Member 5 |
| Member 5 | Member 1 |

Reviewers reply within 24 hours. Check: does it run? any secrets committed? is user input validated?
is output escaped (`{{ }}`, not `{!! !!}`)? are names clear? Leave at least one real comment, then
**Approve** or **Request changes**.

## Before opening a PR
- The app runs.
- `php artisan migrate:fresh --seed` works.
- `php artisan test` passes (see "Tests" below).

## Never commit
`.env`, passwords, `vendor/`, `node_modules/`, uploaded files, database dumps (`backups/`).

## Migrations
Never edit a migration that is already on `main`. Create a new migration instead.

## Files that cause merge conflicts
| File | Rule |
|------|------|
| `routes/web.php` | Add your routes in your own commented block. Never reformat or reorder the file. |
| `resources/views/layouts/app.blade.php` | Member 1 only. |
| `app/Models/User.php` | Add your relationship at the very bottom. Pull `main` just before editing. |
| `database/seeders/DatabaseSeeder.php` | Write your own seeder, then add only one `$this->call(...)` line. |

## Tests
Tests use a **separate** database, `teamboard_test`, because they wipe it (`RefreshDatabase`).
Never point tests at `teamboard`.

```bash
psql -U postgres -c "CREATE DATABASE teamboard_test;"   # once
npm run build                                            # once, the page tests need the built assets
php artisan test
```

GitHub Actions runs the same tests on every push and pull request (`.github/workflows/tests.yml`).
A red ✗ on your PR means a test failed: click **Details** to see which one.
