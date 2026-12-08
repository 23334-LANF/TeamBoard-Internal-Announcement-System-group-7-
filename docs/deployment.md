# Deploying TeamBoard

How to run TeamBoard locally and on Apache, and which settings change in production.

## 1. Run locally (development)

Follow **Setup** in the [README](../README.md), then:

```bash
npm run dev          # terminal 1: Vite, rebuilds CSS/JS when you save
php artisan serve    # terminal 2: http://127.0.0.1:8000
```

`php artisan serve` is for development only. A real intranet server uses Apache (below).

## 2. Run on Apache

### Rule number one: the web root is `public/`

Apache's `DocumentRoot` must point at the project's **`public/`** folder, **never the project root**.
If it pointed at the root, anyone could download `.env` (database password, `APP_KEY`), `composer.json`, `storage/logs`, and so on.
Only `public/index.php`, `public/build/` and the static files in `public/` should be reachable.

### Enable mod_rewrite and AllowOverride

Laravel sends every request through `public/index.php` using the rules in `public/.htaccess`. Apache needs:

- `mod_rewrite` enabled
  - XAMPP: in `C:\xampp\apache\conf\httpd.conf` make sure `LoadModule rewrite_module modules/mod_rewrite.so` has no `#` in front
  - Ubuntu: `sudo a2enmod rewrite`
- `AllowOverride All` for the `public/` folder, so `.htaccess` is read

### Virtual host

**XAMPP on Windows**: add to `C:\xampp\apache\conf\extra\httpd-vhosts.conf`:

```apache
<VirtualHost *:80>
    ServerName teamboard.local
    DocumentRoot "C:/xampp/htdocs/teamboard/public"
    <Directory "C:/xampp/htdocs/teamboard/public">
        AllowOverride All
        Require all granted
        Options -Indexes
    </Directory>
</VirtualHost>
```

Then add this line to the hosts file (`C:\Windows\System32\drivers\etc\hosts`, edit as Administrator):

```
127.0.0.1   teamboard.local
```

**Ubuntu**: create `/etc/apache2/sites-available/teamboard.conf` with the same block (paths like `/var/www/teamboard/public`), then:

```bash
sudo a2ensite teamboard
sudo a2enmod rewrite
sudo systemctl reload apache2
echo "127.0.0.1 teamboard.local" | sudo tee -a /etc/hosts
```

Restart Apache and open `http://teamboard.local`.

`Options -Indexes` turns off directory listings, so a folder without an index file returns 403 instead of a list of files.

### PHP settings for Apache

Apache uses its own `php.ini` (XAMPP: `C:\xampp\php\php.ini`; Ubuntu: `/etc/php/8.3/apache2/php.ini`). In it:

- enable `extension=pdo_pgsql` and `extension=pgsql`
- `upload_max_filesize = 10M` and `post_max_size = 12M` (document uploads)

Restart Apache after editing.

### Folder permissions

The web server must be able to **write** to `storage/` and `bootstrap/cache/` (logs, sessions, compiled views, uploaded documents). On Linux:

```bash
sudo chown -R $USER:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

On Windows/XAMPP this normally works without changes.

## 3. The `.env` file

`.env` holds the settings for one machine: database password, `APP_KEY`, debug mode.

- `.env` is **never committed** (it is in `.gitignore`). If it is committed by mistake: `git rm --cached .env`, commit, and **change every password that was in it**.
- `.env.example` **is** committed. It lists every setting with safe values and no real passwords. When you add a new setting, add it to `.env.example` too.
- After changing `.env`, run `php artisan config:clear` (or `optimize:clear`, below).

### Development vs production

| Setting | Development | Production | Why |
|---------|-------------|------------|-----|
| `APP_ENV` | `local` | `production` | Laravel turns off development helpers |
| `APP_DEBUG` | `true` | **`false`** | With `true`, errors show stack traces, file paths and settings to anyone (security report S-03) |
| `APP_URL` | `http://localhost:8000` | `https://teamboard.yourcompany.local` | Used for links and redirects |
| `LOG_LEVEL` | `debug` | `warning` | Smaller logs; still records failed logins |
| `SESSION_SECURE_COOKIE` | (not set) | `true` | Session cookie only sent over HTTPS (security report S-04) |
| `DB_PASSWORD` | your local password | a strong, unique password | |
| `APP_KEY` | from `php artisan key:generate` | its own key, generated on the server | Encrypts sessions and cookies; never share it |

The file `.env.production.example` contains these production values. Copy it to `.env` on the server and fill in the password.

Production also needs **HTTPS**. TeamBoard then automatically adds the `Strict-Transport-Security` header.

## 4. Production speed-ups

Run these on the server after every deployment:

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

To undo the caches, for example after editing `.env`:

```bash
php artisan optimize:clear
```

## 5. Directory structure

| Folder | What is in it |
|--------|---------------|
| `app/` | PHP code: models (`app/Models`), controllers (`app/Http/Controllers`), middleware, form requests, policies, listeners |
| `routes/` | `web.php` (every page's URL, grouped by module owner) and `auth.php` (login, register, password reset) |
| `resources/views/` | Blade templates: `layouts/`, `employees/`, `announcements/`, `documents/`, `auth/`, `errors/` |
| `resources/css`, `resources/js` | Source files that Vite builds into `public/build/` |
| `database/` | `migrations/` (table structure), `factories/` (fake data for tests), `seeders/` (demo data) |
| `storage/` | Logs (`storage/logs/laravel.log`), sessions, cache, and uploaded documents (`storage/app/private/documents`, never public) |
| `public/` | The web root: `index.php`, built assets, `css/` and `js/` per module |
| `tests/` | `Feature/` (pages and access rules) and `Unit/` (policies) |
| `config/` | Laravel settings, mostly read from `.env` |
| `bootstrap/` | App start-up and middleware registration (`bootstrap/app.php`) |
| `docs/` | This guide, the [security report](security-report.md) and the [maintenance checklist](maintenance.md) |
