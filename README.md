# Service CRM — Persian (RTL) CRM demo
Pure PHP 8.2+ custom MVC · MySQL/MariaDB · Bootstrap 5 RTL · Vanilla JS · Chart.js · Vazirmatn font.
No framework, no ORM, **no Composer / Node / Docker needed** — upload and run on ordinary Apache shared hosting.
All third-party front-end files (Bootstrap, Bootstrap Icons, Chart.js, Vazirmatn) are already vendored in `public/assets/vendor/` (no CDN, works offline).

## 1. Requirements
* PHP **8.2+** with extensions: `pdo_mysql`, `mbstring` (ctype/json/session are standard). `intl` is optional (only used by the test script).
* MySQL **8.0+** or MariaDB **10.4+** (InnoDB, utf8mb4)
* Apache with `mod_rewrite` and `AllowOverride All` (Nginx: see §5)

## 2. Install
1. **Upload** the whole project folder to the server.
2. **Create the database** (name `service_crm` locally; on shared hosting use the name your panel gives you, e.g. `cpuser_service_crm`) and a DB user with all privileges on it.
3. **Import** in phpMyAdmin (or CLI), in this order:
   * `database/schema.sql` — tables + the five pipeline stages
   * `database/seed.sql` — demo users, 33 leads, 31 follow-ups, ~200 activities
   ```bash
   mysql -u root -p < database/schema.sql
   mysql -u root -p < database/seed.sql
   ```
   *Shared hosting:* select your database first and delete the two lines marked `LOCAL ONLY` (`CREATE DATABASE` / `USE`) at the top of both files.
   Seed dates are relative to the import moment, so there are always overdue / today / upcoming follow-ups for demos. Re-import `seed.sql` any time to reset the demo data.
4. **Configure** `config/database.php` (host, database, username, password) — this file is outside `public/` and protected by `.htaccess`.
5. **Configure** `config/app.php`: company name, currency label, time zone (default `Asia/Tehran`), `base_url`, `debug` (keep `false` in production).
6. Make `storage/` writable by PHP (`chmod 775 storage storage/logs storage/cache`). Logs go to `storage/logs/`, login-throttle files to `storage/cache/`.

## 3. Web root & base URL
**Best (recommended):** point the domain/sub-domain **document root to `/public`**. Nothing else is web-reachable. Leave `base_url` empty.

**If the host cannot change the document root** (typical shared hosting): keep the project in e.g. `public_html/crm/`. The included root `.htaccess` internally rewrites every request into `public/`, and `app/ config/ core/ database/ routes/ storage/` each contain a deny-all `.htaccess`, so their files are never served. Set in `config/app.php`:
```php
'base_url' => '/crm',   // the sub-folder URL path ('' if installed at the domain root)
```
Verify after install that `https://your-site/crm/config/database.php` returns **403/404**.

Local development: `php -S 127.0.0.1:8080 -t public`

## 4. Demo logins  (**change these before showing the app to anyone else!**)
| Role | Username | Password |
|---|---|---|
| Admin (full access) | `admin` | `Admin@12345` |
| Manager | `manager` | `Manager@12345` |
| Sales rep 1 | `sales1` | `Sales@12345` |
| Sales rep 2 | `sales2` | `Sales@12345` |

**Changing credentials:** log in → *تنظیمات (Settings)* → *تغییر رمز عبور*; admins/managers can also reset others from *کاربران (Users)*. For a real deployment delete the demo users (or at least change every password) and create your own admin.

## 5. Nginx (not Apache)
```nginx
root /path/to/project/public;
location / { try_files $uri /index.php?$query_string; }
location ~ \.php$ { include fastcgi_params; fastcgi_param SCRIPT_FILENAME $document_root/index.php; fastcgi_pass unix:/run/php/php8.2-fpm.sock; }
```

## 6. Roles
| | Admin | Manager | Sales |
|---|---|---|---|
| Dashboard | all data | all data | own leads only |
| Leads / customers | all, delete | all, create/edit/delete, assign | only leads assigned to them; create (auto-assigned to self), edit, move stage — **no delete** |
| Pipeline | all | all | own leads |
| Follow-ups | all, delete | all, delete | only their own |
| Users | everything | create/edit/disable **sales** users only | no access |
| Settings | profile, password, stage titles | profile, password | profile, password |
Every rule is enforced server-side (route middleware + per-record checks in controllers/services).

## 7. Architecture
```
public/index.php        front controller (all requests)      routes/web.php   route table (named routes)
core/                   App, Router, Request, Response, View, Database(PDO), Model, Controller, Auth, Validator, Csrf, Session, Paginator, Logger
app/Controllers         thin: validate → call service → redirect/render
app/Services            business rules: LeadService, FollowUpService, DashboardService, AuthService, JalaliDateService
app/Models              ALL SQL lives here (prepared statements only)
app/Views               plain PHP templates (no SQL, everything escaped with e())
config/  database/  storage/  tests/
```
Tables: `users`, `pipeline_stages`, `leads`, `follow_ups`, `activities` (+ FK cascade rules and the required indexes — see `database/schema.sql`).

### Business rules worth knowing
* **Stage ⇄ status:** a lead in the final stage (`WON_LOST`) must be `won` or `lost` (+ optional `lost_reason`); any other stage means `active`. Closing a lead cancels its pending follow-ups; re-opening it makes it active again.
* **Follow-up consistency:** `leads.next_follow_up_at` always equals the earliest *pending* follow-up. Editing that field on the lead form reschedules (or creates / cancels) that follow-up; completing/cancelling/creating follow-ups re-syncs the lead. Re-assigning a lead moves its pending follow-ups to the new owner. Everything runs in DB transactions.
* **Follow-up buckets** (mutually exclusive): *overdue* = pending and time < now · *today* = pending, now ≤ time ≤ end of today · *upcoming* = pending, after today.
* **Customers** have no table in the spec: a customer is a phone number found in `leads`, with all of its requests (history). "Customers" = those with at least one won deal.
* **Dates:** stored as Gregorian `DATE/DATETIME`; `JalaliDateService` converts both ways (exact break-table algorithm, no extension needed). Inputs accept Persian/Arabic/Latin digits; times default to 09:00 when only a date is given.
* **Pipeline stage titles** can be renamed in Settings (admin); the English `stage_key`s never change.

## 8. Security checklist (implemented)
PDO real prepared statements everywhere · CSRF token on every non-GET request (forms + AJAX header) · output escaping (`e()`) · strict CSP (no inline JS) + X-Frame-Options/nosniff/Referrer-Policy · `password_hash()` (bcrypt, auto-rehash) · session ID regenerated on login/logout, HttpOnly + SameSite=Lax (+Secure on HTTPS) cookies, idle timeout · login throttling (5 failures / 10 min per IP+username, file based) and a generic error message · role checks on every protected route · errors logged to `storage/logs`, never shown (`debug=false`) · config/app/core/storage folders denied by `.htaccess` · open-redirect-safe post-login target.

## 9. Tests
```bash
php tests/jalali_test.php                       # date conversion: reference dates, validation, 200 years vs ICU
tests/smoke_test.sh http://127.0.0.1:8080       # end-to-end checks on a running install with demo data (login, pages, roles, CSRF, pipeline rules)
```

## 10. Customising for a new client
Edit `config/app.php` (name, company, currency, time zone), `config/labels.php` (Persian labels for sources / request types / roles…), brand colours at the top of `public/assets/css/app.css`, then re-seed with the client's own data.

## 11. Credits / licences
Bootstrap 5.3 (MIT), Bootstrap Icons (MIT), Chart.js 4 (MIT), Vazirmatn font (SIL OFL 1.1) — licence files are next to the vendored assets.
