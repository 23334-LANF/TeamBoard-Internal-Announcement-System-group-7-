# TeamBoard security report

**Author:** Member 5 (Security, Testing and Deployment)
**Date:** 8 December 2026
**Scope:** TeamBoard running locally (`php artisan serve` on `http://127.0.0.1`), code on `main` after PR #8 (all four modules merged).
**Rule followed:** only our own local copy was tested. No other site or network was scanned.

## Method

1. **Manual tests with `curl`** against the running app, logged out, as `employee@teamboard.test` and as `admin@teamboard.test`. Each check in the table below was run before and after the fixes.
2. **Browser DevTools** to read response headers and cookie flags.
3. **Automated tests** (`php artisan test`) that repeat the important checks on every pull request through GitHub Actions:
   `tests/Feature/SecurityTest.php`, `tests/Unit/AccessControlTest.php` and the module tests (`EmployeeDirectoryTest`, `AnnouncementTest`, `DocumentTest`, `AuthRolesTest`).
4. **OWASP ZAP baseline scan:** to do. Run it against `http://127.0.0.1:8000` while logged in and add any new findings below as S-08 onwards.

## OWASP checklist

| Risk | What we tried | Result | Protection |
|------|---------------|--------|------------|
| Broken access control | Logged out: open `/dashboard`, `/employees`, `/announcements`, `/documents`, `/documents/1/download` | **Pass**: all redirect (302) to `/login` | `auth` middleware on every route except login/register |
| | Employee opens `/employees/5/edit` (admin page) | **Pass**: 403 | `admin` middleware |
| | Employee opens `/announcements/1/edit` (admin's notice) | **Pass**: 403 | `AnnouncementPolicy` + `Gate::authorize` |
| | Employee deletes the admin's document (`DELETE /documents/1`) | **Pass**: 403 | `DocumentPolicy` |
| | Employee sends `is_pinned=1` and another `user_id` when posting a notice | **Pass**: ignored | not in `$fillable`; author always the logged-in user |
| SQL injection | `q=' OR 1=1 --` in the directory and document search | **Pass**: 200, "0 people found", no error | Eloquent query builder bindings |
| | `department=1 OR 1=1` in the directory filter | **Pass**: rejected by validation | `integer` validation rule |
| XSS | Notice with title `<script>alert(1)</script>` and body `<img src=x onerror=alert(2)>` | **Pass**: shown as text (`&lt;script&gt;…`) | Blade `{{ }}`; bodies use `nl2br(e(...))` |
| CSRF | `POST /login` without `_token` | **Pass**: 419 | `@csrf` on every form; `VerifyCsrfToken` |
| Weak passwords / auth | Look at stored passwords | **Pass**: bcrypt (`$2y$12$…`) | `hashed` cast / `Hash::make` |
| | 6 wrong passwords in a row for the admin | **Pass**: "Too many login attempts. Please try again in 47 seconds."; the correct password is also refused while locked | Breeze `LoginRequest` rate limit (5 tries) |
| | Session cookie flags | **Pass**: `HttpOnly`, `SameSite=Lax`; `Secure` must be on in production (S-04) | `config/session.php` |
| Insecure file upload | Upload `shell.php` | **Pass**: rejected ("Only PDF, Word, … files are allowed") | `mimes` + `extensions` rules |
| | Upload a PHP script renamed to `report.pdf`; a text file renamed to `.docx` | **Pass**: rejected (S-07) | content-vs-extension check in `StoreDocumentRequest` |
| | Upload a file over 10 MB | **Pass**: rejected | `max:10240` |
| | Open an uploaded file directly by URL (`/storage/documents/...`) | **Pass**: 404 (S-06) | private disk, random names, `'serve' => false` |
| Misconfiguration | Open `/.env`, `/../.env`, `/storage/`, `/build/` | **Pass**: 404, no directory listing | web root is `public/` |
| | Error pages | **Fixed** (S-05) | custom error views |
| | `APP_DEBUG=true` | **Production setting documented** (S-03) | `docs/deployment.md` |
| Missing security headers | Response headers on `/login` | **Fixed** (S-01) | `SecurityHeaders` middleware |
| Logging and monitoring | Wrong password, then look at `storage/logs/laravel.log` | **Fixed** (S-02) | `LogAuthenticationEvents` listener |

## Findings

| ID | Vulnerability | Severity | How to reproduce | Fix applied | Re-test |
|----|---------------|----------|------------------|-------------|---------|
| S-01 | Missing security headers (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`). The site could be framed (clickjacking). | Low | `curl -I http://127.0.0.1:8000/login`: none of the headers present | `App\Http\Middleware\SecurityHeaders` added to every response; `Strict-Transport-Security` added on HTTPS | **Pass**: all four headers present, also on 404 pages. `SecurityTest` |
| S-02 | Failed logins were not logged, so a password-guessing attack would go unnoticed. | Medium | Log in with a wrong password; `storage/logs/laravel.log` has no entry | `App\Listeners\LogAuthenticationEvents`: warning for failed logins and lockouts (email + IP, never the password), info for logins and logouts | **Pass**: `local.WARNING: Failed login {"email":"admin@teamboard.test","ip":"127.0.0.1"}`; the password is not in the log. `SecurityTest` |
| S-03 | `.env.example` has `APP_DEBUG=true`. If copied to a live server, errors would show stack traces, file paths and settings. | High (production only) | Cause an error with `APP_DEBUG=true` | Production settings (`APP_ENV=production`, `APP_DEBUG=false`) documented in `docs/deployment.md`. The development default stays `true`. | **Pass** (documentation) |
| S-04 | Session cookie has no `Secure` flag, so it could be sent over plain HTTP. | Low (local) / Medium (production) | DevTools → Application → Cookies | Production must run on HTTPS with `SESSION_SECURE_COOKIE=true` (documented in `docs/deployment.md`) | **Pass** (documentation) |
| S-05 | Default Laravel error pages. They are not branded and offer no way back to the app. | Low | Open `/no-such-page` | Custom `resources/views/errors/{403,404,419,429,500,503}.blade.php` with their own layout (works even if the database is down) | **Pass**: "Page not found" / "Access denied" pages. `SecurityTest` |
| S-06 | Laravel 11+ serves the private `local` disk at `/storage/{path}` (signed URLs), which bypasses the download controller. | Low | `php artisan route:list` shows `storage.local` | `'serve' => false` for the `local` disk (fixed by Member 4 in PR #8) | **Pass**: route gone, `/storage/documents/...` gives 404. `DocumentTest` |
| S-07 | A script renamed to `.pdf` passed the `mimes` rule when its content looked like plain text (`txt` is an allowed type). | Low (file stored privately with a random name, never executed) | Upload a text file named `letter.docx` | Extra check in `StoreDocumentRequest::after()`: a non-`.txt` file whose content is text is rejected (fixed by Member 4 in PR #8) | **Pass**. `DocumentTest` |

## Accepted risks and future work

- **Content-Security-Policy** is not set yet. Breeze's pages use Alpine.js, which needs `'unsafe-eval'`, and the Vite dev server needs extra allowances. Add a CSP after testing every page in the browser.
- **Self-registration** is open: anyone who can reach the site can create an employee account. On a real intranet, disable registration or restrict it to the company email domain.
- **OWASP ZAP** and **Burp Suite** scans are still to be run and recorded here.
