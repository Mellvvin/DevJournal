# DevJournal — PHP & MySQL Multi-User Blog System

A role-based, multi-user blog platform built with **PHP 8, MySQL and vanilla JavaScript** (no frameworks). Database-backed content management, three access levels, and a polished, animated UI with dark mode.

## Features

**Roles** — `admin`, `author`, `reader` (permission matrix below).

**Reading**
- Home page with typed hero, count-up stats, featured post, category chips, sorting (latest / popular / most liked), tag filter, pagination
- Post pages with Markdown rendering, auto table of contents with scroll-spy, reading time, reading-progress bar, copy-code buttons, related posts
- Likes and bookmarks (AJAX, heart burst animation), view counter (once per session), comments
- Command palette: `Ctrl/Cmd + K` (or `/`) for instant search
- Author pages, saved-posts page, profile settings (bio, password)
- Dark mode (no flash on load), `prefers-reduced-motion` support

**Writing (author / admin)**
- Markdown editor with toolbar and live server-side preview
- Tags (max 5), categories, draft / published status
- Dashboard with analytics: totals, top posts bar chart, sortable table with filter

**Admin**
- Manage users and roles, manage categories, feature a post on the home page, edit any post

### Permission matrix

| Action | Anonymous | Reader | Author | Admin |
|---|:-:|:-:|:-:|:-:|
| Read published posts | ✔ | ✔ | ✔ | ✔ |
| Comment, like, bookmark | | ✔ | ✔ | ✔ |
| Write / edit / delete own posts | | | ✔ | ✔ |
| Edit / delete any post, feature posts | | | | ✔ |
| Manage users, roles, categories | | | | ✔ |

## Security measures
- PDO prepared statements everywhere (no string-built SQL); `LIKE` wildcards escaped
- Passwords hashed with `password_hash`, rehashed when needed; session ID regenerated on login
- CSRF token on every state-changing request (forms and AJAX via `X-CSRF-Token`)
- Output escaped with `htmlspecialchars`; the Markdown renderer escapes first and only linkifies `http(s)` URLs
- Server-side role and ownership checks on every protected page and API
- Open-redirect guard on the login `next` parameter; login does not reveal whether a user exists

## Setup

Requires PHP 8.1+ (with `pdo_mysql`) and MySQL/MariaDB (XAMPP works).

```bash
# 1a. NEW install: create the database and tables
mysql -u root -p < schema.sql          # Windows PowerShell: use phpMyAdmin > Import instead

# 1b. UPGRADING from v1: add the new columns/tables (safe to re-run)
php bin/migrate.php

# 2. (Optional) credentials via env vars BLOG_DB_DSN / BLOG_DB_USER / BLOG_DB_PASS, or edit config/config.php

# 3. Add demo users and content (safe to re-run)
php bin/seed.php

# 4. Run
php -S localhost:8000 -t public
```

On XAMPP/Windows: `C:\xampp\php\php.exe bin\migrate.php`, then `C:\xampp\php\php.exe bin\seed.php`, then `C:\xampp\php\php.exe -S localhost:8000 -t public`.
Start MySQL in the XAMPP control panel first.

To create your own admin instead of the demo one: `php bin/create_admin.php <username> <email> <password>`.

### Demo accounts (created by `bin/seed.php`)
Password for all: **`Demo1234!`**

| Username | Role |
|---|---|
| `admin` | admin |
| `maya`, `daniel`, `amara` | author |
| `sam`, `zoe`, `leo` | reader |

Change or delete these before deploying anywhere public.

## Testing
The end-to-end suite (`test/e2e.py`, 51 checks) covers registration, role enforcement, ownership checks, CSRF, XSS escaping, drafts, search, tags, likes/bookmarks API, preview API, view counting and featured posts. It runs against a SQLite copy of the schema because the SQL is kept portable; run `test/run.sh`.

## Project structure
```
bin/         migrate.php, seed.php, create_admin.php (CLI only)
config/      configuration
includes/    db, auth, helpers, markdown renderer, queries, UI components, header/footer
public/      pages, api/ (toggle, search, preview), assets/ (style.css, app.js)
schema.sql   full MySQL schema
```

## Ideas for extension
Email verification, password reset, image uploads, RSS feed, comment replies, rate limiting, caching of popular queries.
