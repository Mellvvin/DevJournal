<?php
// Usage: php bin/seed.php
// Adds demo users, posts, tags, comments, likes and views so the site looks alive.
// Safe to re-run: anything that already exists is skipped.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../includes/bootstrap.php';

mt_srand(42);                       // deterministic "random" numbers
const DEMO_PASSWORD = 'Demo1234!';
$pdo = db();
$now = time();
$ts  = fn(float $daysAgo) => date('Y-m-d H:i:s', (int)($now - $daysAgo * 86400));

/* ---------- Users ---------- */
$users = [
    ['admin', 'admin@devjournal.test', 'admin',  'Keeps the lights on at DevJournal.'],
    ['maya',  'maya@devjournal.test',  'author', 'Backend engineer. Loves boring, reliable systems and good error messages.'],
    ['daniel','daniel@devjournal.test','author', 'Frontend developer obsessed with accessibility and small animations.'],
    ['amara', 'amara@devjournal.test', 'author', 'Self-taught developer writing down everything she learns.'],
    ['sam',   'sam@devjournal.test',   'reader', 'Junior dev. Reading everything.'],
    ['zoe',   'zoe@devjournal.test',   'reader', 'Design student learning to code.'],
    ['leo',   'leo@devjournal.test',   'reader', ''],
];
$uid = [];
foreach ($users as $i => [$name, $email, $role, $bio]) {
    $st = $pdo->prepare('SELECT id FROM users WHERE username = ?');
    $st->execute([$name]);
    $id = $st->fetchColumn();
    if (!$id) {
        $pdo->prepare('INSERT INTO users (username, email, password_hash, role, bio, created_at) VALUES (?,?,?,?,?,?)')
            ->execute([$name, $email, password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT), $role, $bio, $ts(45 - $i * 3)]);
        $id = $pdo->lastInsertId();
        echo "user  + $name ($role)\n";
    }
    $uid[$name] = (int)$id;
}

$cat = [];
foreach ($pdo->query('SELECT id, slug FROM categories')->fetchAll() as $c) $cat[$c['slug']] = (int)$c['id'];

/* ---------- Posts ---------- */
$posts = [
 ['maya', 'technology', 'Why prepared statements are non-negotiable', 'php, security, mysql', 1, 28, <<<'MD'
SQL injection is old, boring, and still shows up in real incident reports. The fix is just as old and just as boring.

## The problem

Building a query by gluing strings together lets user input change the *meaning* of the query, not just its values.

```php
// Dangerous: input becomes part of the SQL
$sql = "SELECT * FROM users WHERE name = '$name'";
```

## The fix

A prepared statement sends the query and the values separately, so the database never confuses data with code.

```php
$stmt = $pdo->prepare('SELECT * FROM users WHERE name = ?');
$stmt->execute([$name]);
```

## Things people forget

- **Identifiers** (table or column names) cannot be bound. Use an allow-list instead.
- `LIKE` patterns still need `%` and `_` escaped if the user should not control wildcards.
- Escaping output for HTML is a *different* problem. Do both.

> Make the safe way the easy way. If your helper functions use prepared statements by default, nobody has to remember anything.
MD],
 ['daniel', 'tutorials', 'Micro-interactions that feel great (and respect reduced motion)', 'css, javascript, accessibility', 0, 24, <<<'MD'
Small animations make an interface feel alive. Done badly, they make some people feel ill.

## Start with the media query

```css
@media (prefers-reduced-motion: reduce) {
  * { animation-duration: .001s !important; transition-duration: .001s !important; }
}
```

## Three effects worth the effort

1. **Hover lift** on cards: a 4px translate and a softer shadow.
2. **Staggered reveal**: set `--i` per item and use it in `transition-delay`.
3. **Count-up numbers** when stats scroll into view.

## Timing rules of thumb

- Under 200ms feels instant. Use it for hovers.
- 300 to 500ms suits entrances.
- Use an ease-out curve. Things that arrive should decelerate.

Animation should explain what changed, not just decorate it.
MD],
 ['amara', 'general', 'What I learned from my first year as a developer', 'career, learning', 0, 21, <<<'MD'
A year ago I could not explain what a foreign key was. Here is what I would tell that person.

## Read more code than you write

Open source projects are free mentors. Pick a small library and read how it handles errors.

## Ask better questions

State what you expected, what happened, and what you already tried. You will often solve it while typing.

## Ship small things

- A finished, ugly project beats a perfect idea in your notes app.
- Every project you ship gives you something concrete to talk about in interviews.

> Progress feels invisible day to day and obvious year to year.
MD],
 ['maya', 'tutorials', 'Designing a database for a multi-user blog', 'mysql, database, php', 0, 17, <<<'MD'
A blog looks simple until you ask who can do what. Here is the schema thinking behind a role-based blog.

## Start with the nouns

`users`, `posts`, `comments`, `categories`, `tags`. Everything else is a relationship.

## Relationships

- A user **has many** posts and comments.
- A post **belongs to** one category but **has many** tags, so tags need a join table.
- Likes and bookmarks are also join tables with a composite primary key, which prevents duplicates for free.

```sql
CREATE TABLE likes (
  user_id INT UNSIGNED NOT NULL,
  post_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, post_id)
);
```

## Roles

A single `role` column (`admin`, `author`, `reader`) is enough. Enforce it in one place on the server, never only in the UI.
MD],
 ['daniel', 'technology', 'Dark mode without the flash', 'css, javascript, ux', 0, 13, <<<'MD'
Nothing says "unpolished" like a white flash before a dark page loads.

## The trick

Set the theme attribute in an inline script in the `<head>`, before the stylesheet paints.

```js
document.documentElement.dataset.theme =
  localStorage.getItem('theme') ||
  (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
```

## Use CSS variables

Define colors once on `:root` and override them under `[data-theme="dark"]`. Components never need to know which theme is active.

## Check contrast

Dark themes fail contrast checks more often than light ones. Test body text *and* muted text.
MD],
 ['amara', 'tutorials', 'Git habits that saved me from myself', 'git, tools, career', 0, 9, <<<'MD'
Most of my Git disasters were avoidable with a few habits.

## Habits

- Commit small and often, with messages that say **why**.
- Branch for every change, even a tiny one.
- Run `git status` before every commit.
- Never commit secrets. Add `.env` to `.gitignore` on day one.

## When it goes wrong

`git reflog` remembers almost everything you did. A "lost" commit is usually still there.

```bash
git reflog
git checkout -b rescue <sha>
```
MD],
 ['maya', 'technology', 'Sessions, cookies and CSRF in plain language', 'php, security', 0, 5, <<<'MD'
Login looks like magic until you see the three moving parts.

## Sessions

The server remembers who you are. Your browser only holds a random ID in a cookie.

## CSRF

Browsers attach cookies to requests automatically, even ones triggered by another site. A CSRF token is a secret value only your own pages know. The server rejects any POST that lacks it.

## Checklist

- Regenerate the session ID on login.
- Hash passwords with `password_hash`, never a plain hash.
- Check the token on **every** state-changing request.
- Validate redirect targets so a login link cannot bounce users to another site.
MD],
 ['daniel', 'general', 'Welcome to DevJournal', 'welcome, community', 0, 2, <<<'MD'
DevJournal is a small, friendly place for developers to write down what they learn.

## What you can do

- **Read** posts and filter by category or tag.
- **Like** and **save** the ones you want to keep.
- **Comment** to join the conversation.
- **Write** your own once an admin makes you an author.

Press `Ctrl+K` anywhere to search. Toggle dark mode from the top bar. Enjoy.
MD],
];

$comments = [
    'Great write-up, bookmarking this.', 'This cleared up something I have been confused about for weeks.',
    'Would love a follow-up with more examples.', 'Needed this today, thank you!',
    'Small nitpick, but otherwise excellent.', 'Shared this with my whole team.',
    'The code samples are really clear.', 'Disagree on one point, but I learned something.',
];
$likers = ['maya', 'daniel', 'amara', 'sam', 'zoe', 'leo', 'admin'];
$readers = ['sam', 'zoe', 'leo', 'maya', 'daniel', 'amara'];

foreach ($posts as $n => [$author, $catSlug, $title, $tags, $featured, $daysAgo, $md]) {
    $slug = slugify($title);
    $st = $pdo->prepare('SELECT id FROM posts WHERE slug = ?');
    $st->execute([$slug]);
    if ($st->fetchColumn()) continue;

    $published = $ts($daysAgo);
    $pdo->prepare('INSERT INTO posts (user_id, category_id, title, slug, body, status, featured, views, published_at, created_at, updated_at)
                   VALUES (?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$uid[$author], $cat[$catSlug] ?? null, $title, $slug, $md, 'published', $featured,
                   mt_rand(80, 1800) + (8 - $n) * 90, $published, $published, $published]);
    $pid = (int)$pdo->lastInsertId();
    sync_tags($pid, $tags);

    // Likes from a deterministic subset of users.
    foreach ($likers as $who) {
        if (mt_rand(0, 99) < 62 && $who !== $author) {
            $pdo->prepare('INSERT INTO likes (user_id, post_id, created_at) VALUES (?,?,?)')
                ->execute([$uid[$who], $pid, $ts(max(0.1, $daysAgo - mt_rand(0, 3)))]);
        }
        if (mt_rand(0, 99) < 25 && $who !== $author) {
            $pdo->prepare('INSERT INTO bookmarks (user_id, post_id, created_at) VALUES (?,?,?)')
                ->execute([$uid[$who], $pid, $ts(max(0.1, $daysAgo - 1))]);
        }
    }
    // 1-3 comments.
    for ($c = 0, $k = mt_rand(1, 3); $c < $k; $c++) {
        $who = $readers[mt_rand(0, count($readers) - 1)];
        $pdo->prepare('INSERT INTO comments (post_id, user_id, body, created_at) VALUES (?,?,?,?)')
            ->execute([$pid, $uid[$who], $comments[mt_rand(0, count($comments) - 1)], $ts(max(0.05, $daysAgo - mt_rand(1, 4) * .7))]);
    }
    echo "post  + $title\n";
}

echo "\nDone. Demo logins (password for all: " . DEMO_PASSWORD . ")\n";
echo "  admin  -> admin   | authors -> maya, daniel, amara | readers -> sam, zoe, leo\n";
