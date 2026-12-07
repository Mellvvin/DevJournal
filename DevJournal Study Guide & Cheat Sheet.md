# DevJournal: Study Guide & Cheat Sheet

Dec 7, 2026 · @meli

## What DevJournal is

DevJournal is a multi-user blog where admins, authors and readers each see and do different things, and the server enforces every rule. It is a portfolio project built with PHP 8, MySQL and vanilla JavaScript, with no frameworks.

| Area | What it has |
| --- | --- |
| Stack | PHP 8 with PDO, MySQL or MariaDB, vanilla JavaScript and CSS |
| Runs on | XAMPP on Windows, PHP's built-in server on port 8000 |
| Roles | admin, author, reader |
| Content | Markdown posts, categories, up to 5 tags per post, drafts |
| Reader features | likes, bookmarks, comments, view counts, Ctrl+K search, author pages, dark mode |
| Author features | Markdown editor with live preview, dashboard with analytics |
| Admin features | manage user roles and categories, feature a post on the home page |
| Tests | 51 end-to-end checks, run against a SQLite copy of the schema |

## Role-based access

Every user has exactly one role, stored in a single `role` column, and each page and API checks it on the server before doing anything. Hiding a button is never the protection.

| Action | Anonymous | Reader | Author | Admin |
| --- | --- | --- | --- | --- |
| Read published posts | Yes | Yes | Yes | Yes |
| Comment, like, bookmark | No | Yes | Yes | Yes |
| Use the dashboard and editor | No | No | Yes | Yes |
| Edit or delete own posts | No | No | Yes | Yes |
| Edit or delete any post | No | No | No | Yes |
| Feature a post on the home page | No | No | No | Yes |
| Manage users, roles, categories | No | No | No | Yes |

What a blocked request looks like:

- Logged out on a protected page: redirected to the login page.
- Reader opens the dashboard: 403 Forbidden.
- Author edits another author's post by changing the ID in the URL: 403 Forbidden.
- Like or comment without a valid CSRF token: rejected.

## Demo accounts and passwords

Seven demo accounts are created by `bin/seed.php`, and all of them use the password `Demo1234!`. Log in with the username or the email.

| Username | Email | Role | Password |
| --- | --- | --- | --- |
| admin | admin@devjournal.test | admin | Demo1234! |
| maya | maya@devjournal.test | author | Demo1234! |
| daniel | daniel@devjournal.test | author | Demo1234! |
| amara | amara@devjournal.test | author | Demo1234! |
| sam | sam@devjournal.test | reader | Demo1234! |
| zoe | zoe@devjournal.test | reader | Demo1234! |
| leo | leo@devjournal.test | reader | Demo1234! |

Change or delete these accounts before putting the site anywhere public.

### If `admin` says invalid username or password

The seed script skips any username that already exists. If an `admin` account was created in your first version, the seed left it alone, so it still has the password you chose then, not `Demo1234!`. I reproduced this on a test database.

The fix is to reset that account's password from the project folder, with MySQL running:

```
C:\xampp\php\php.exe bin\create_admin.php admin admin@devjournal.test Demo1234!
```

This finds the existing `admin` by username, sets its password to `Demo1234!` and keeps it an admin. It prints `Existing user promoted to admin.` The account keeps its old email, so log in with the username `admin`. The other six accounts are not affected.

## Five-step demo script

A five-minute tour that shows every role in turn. Start the server first with `C:\xampp\php\php.exe -S localhost:8000 -t public`.

1. **Logged out.** On the home page, show the typed headline, count-up stats and featured post. Filter by category chip, change the sort (Latest, Popular, Most liked), click a tag, press `Ctrl+K` to search, and toggle dark mode.
2. **Logged out, on a post.** Show the table of contents highlighting as you scroll, the progress bar and the copy button on code blocks. Click Like to show it sends you to the login page.
3. **Log in as `sam` (reader).** Like and bookmark a post, then leave a comment. Open your avatar menu for Saved and Settings. Then type `/dashboard.php` in the address bar to show the 403.
4. **Log in as `maya` (author).** Open the dashboard, click New post, write some Markdown and watch the live preview. Add tags, publish, and enjoy the confetti. Then change the ID in an edit URL to one of `daniel`'s posts to show the 403.
5. **Log in as `admin`.** Show the member breakdown, promote `sam` to author on the Users page, and tick Feature on the home page for a post to change the hero.

## Interview talking points

Lead with this: the same URL behaves differently for each role, and the server enforces it, not just the interface.

- **Authorization on the server.** Every page and API checks the user's role, and edits also check ownership, so an author cannot touch another author's post by editing a URL.
- **Security basics done properly.** Prepared statements for all SQL, `password_hash` for passwords, a CSRF token on every state-changing request, and escaped output.
- **A safe Markdown renderer.** It escapes all HTML first, then adds formatting, and only turns `http` and `https` links into links.
- **A real data model.** Tags are many-to-many through a join table. Likes and bookmarks use a composite primary key, so a user cannot like a post twice.
- **No frameworks, on purpose.** It shows that you understand sessions, routing, PDO and the request cycle rather than only a framework's API.
- **Polish that serves users.** AJAX likes with no page reload, a command palette for search, dark mode without a flash, and support for reduced motion.
- **Tested.** 51 end-to-end checks cover roles, ownership, CSRF, XSS escaping, drafts, search, tags, likes and the preview API.

### Likely questions

| Question | Short answer |
| --- | --- |
| How do you stop SQL injection? | Every query uses PDO prepared statements, so input is sent as values and never joined into the SQL. Table names come from a fixed list, and `LIKE` wildcards are escaped. |
| How are roles enforced? | One `role` column, checked in a shared helper at the top of each protected page and API. Ownership is checked separately for edits and deletes. |
| What is CSRF and how did you handle it? | A forged request from another site rides on the user's cookie. Each session has a secret token that forms and AJAX calls must send back, and the server rejects requests without it. |
| Why not use Laravel? | To learn and show the fundamentals first. The structure of shared includes, a query layer and helpers maps cleanly onto a framework later. |
| How do you prevent XSS? | All output goes through `htmlspecialchars`, and the Markdown renderer escapes before it formats. The tests post a `<script>` tag and check it comes back escaped. |
| What would you improve next? | Email verification, password reset, rate limiting on login, image uploads, comment replies, and an RSS feed. |
| What was hardest? | Keeping the SQL portable and the like, bookmark and view features correct under repeated clicks, which is why the tests cover toggling on and off. |

## Security measures

Each measure maps to a named attack, which makes it easy to explain in an interview.

| Measure | What it protects against |
| --- | --- |
| PDO prepared statements, `LIKE` wildcards escaped | SQL injection |
| `password_hash` and `password_verify` | Stolen database exposing plain passwords |
| Session ID regenerated on login | Session fixation |
| CSRF token on every form and AJAX call | Forged requests from other sites |
| Output escaped with `htmlspecialchars` | Cross-site scripting (XSS) |
| Markdown renderer escapes first, links limited to `http` and `https` | Script injection through post content, `javascript:` links |
| Role and ownership checks on every protected page and API | Privilege escalation, editing other people's posts |
| Login `next` parameter validated | Open redirects |
| Same error for wrong username and wrong password | Revealing which usernames exist |

## Running it on Windows

Start MySQL (and Apache, if you use phpMyAdmin) in the XAMPP control panel, then run these from the project folder.

| Step | Command | When |
| --- | --- | --- |
| Upgrade the database | `C:\xampp\php\php.exe bin\migrate.php` | Once, if the database came from version 1. Safe to repeat. |
| Add demo data | `C:\xampp\php\php.exe bin\seed.php` | Once. Safe to repeat, existing rows are skipped. |
| Reset the admin password | `C:\xampp\php\php.exe bin\create_admin.php admin admin@devjournal.test Demo1234!` | Only if `admin` cannot log in. |
| Start the site | `C:\xampp\php\php.exe -S localhost:8000 -t public` | Every time. Stop the old server first with `Ctrl+C`. |

Then open `http://localhost:8000`.

### Where things live

| Folder | Contents |
| --- | --- |
| `bin/` | Command-line scripts: migrate, seed, create\_admin |
| `config/` | Database settings |
| `includes/` | Database, auth, helpers, Markdown renderer, queries, UI parts, header and footer |
| `public/` | The pages, the `api/` endpoints (toggle, search, preview) and `assets/` (CSS and JavaScript) |
| `test/` | The end-to-end tests |
| `schema.sql` | The full MySQL schema for a fresh install |
