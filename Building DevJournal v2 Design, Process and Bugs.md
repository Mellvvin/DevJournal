# Building DevJournal v2: Design, Process and Bugs

Dec 7, 2026 · @meli

Version 2 was built bottom-up: data model first, then shared code, then pages, then styling, then tests. Every bug found along the way is listed below.

## Where it started

The work began with the data model, not the look. Animations on a weak foundation do not hold up, so the first question was what the site needed to know.

- **New data:** tags, likes, bookmarks, view counts, a featured flag and a user bio.
- **Schema:** `schema.sql` was rewritten for fresh installs.
- **Migration:** `bin/migrate.php` upgrades an existing database. It can be re-run safely because it ignores "column already exists" errors.
- **Syntax check:** the schema was parsed in MySQL mode, because there was no MySQL in the build sandbox.

## How it was built

The build ran in four layers, each depending only on the one before it.

1. **Shared code layer.** All logic went into `includes/` before any page was touched.
   - `queries.php` has one `fetch_posts()` function that handles search, category, tag, sort, author, bookmarks and paging. Every page reuses it.
   - `markdown.php` is a small renderer written in-house. It escapes all HTML first and only then adds formatting, so a `<script>` in a post cannot run.
   - `ui.php` and `helpers.php` hold post cards, like buttons, avatars and icons.
2. **Pages and APIs.** The home page, post page, dashboard and editor were rebuilt, and author, bookmarks and profile pages were added. Three small JSON endpoints serve likes and bookmarks, search and the editor preview.
   - Likes and bookmarks send a CSRF token in a request header.
   - Views count once per session, and the author's own views do not count.
3. **CSS and JavaScript last.** `style.css` and `app.js` were written after the markup existed, using the real class names pulled from the PHP, so nothing was left unstyled. The effects are staggered reveals, a card spotlight and tilt, a typed headline, count-up numbers, a progress bar, a heart burst, toasts, confetti and a `Ctrl+K` palette, all respecting reduced motion.
4. **Demo data and tests.** `seed.php` uses a fixed random seed so the data is identical on every run. The end-to-end tests grew from about 20 checks to 51, and every page was opened in a real Chrome and checked in screenshots.

## Bugs found

Eight bugs were found, five in the product and three where the tests were wrong and the code was fine.

| Where | Bug | Fix |
| --- | --- | --- |
| Product | The featured card was a link containing other links (tags, author), which is invalid HTML, so the browser split it into three broken boxes. | The card became a plain container with one stretched title link. |
| Product | "On this page" appeared twice in the post sidebar, once from the markup and once from CSS. | Removed one. |
| Product | Card previews read "The problem Building a query…" because heading lines were glued into the text. | Excerpts now drop heading lines. |
| Product | A page size of 5 looked odd in a two-column grid. | Page size is now 6. |
| Product | `admin` could not log in. The seed skips usernames that already exist, so an old `admin` kept its old password. | Reproduced it, and gave the `create_admin.php` reset command. The seed itself still has this gap. |
| Test | "Register without CSRF is rejected" reused a client that was already logged in, so it did not test what it claimed. | Uses a fresh client. |
| Test | "Like needs login" borrowed another session's token, so it failed on CSRF before reaching the login check. | Uses its own session's token. |
| Test | Two checks looked for the old "No posts found" text after the empty-state wording changed. | Updated the expected text. |

Two smaller test-harness problems also came up. The test server died between separate commands, giving "connection refused", so server start and tests now run in one script. And the search palette looked empty in one screenshot because the script typed before the field had focus. Typing by hand worked.

## What was not verified

Version 2 was never run on real MySQL during the build. The 51 end-to-end tests ran on a SQLite copy of the schema. The SQL was kept portable and its syntax was checked against MySQL, so it is expected to work, but the first real MySQL run is on your own machine.

Open improvement: make `seed.php` reset the demo passwords on accounts that already exist, which would prevent the admin login problem for good.
