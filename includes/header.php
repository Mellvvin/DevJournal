<?php
$u = current_user();
$flashes = take_flash();
$metaDesc = $metaDesc ?? 'DevJournal: tutorials, notes and ideas from developers.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= e($metaDesc) ?>">
  <meta name="theme-color" content="#4f46e5">
  <title><?= e(($pageTitle ?? 'Home') . ' · ' . config('site_name')) ?></title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%234f46e5'/%3E%3Cpath d='M10 9h6a7 7 0 0 1 0 14h-6z' fill='none' stroke='white' stroke-width='3' stroke-linejoin='round'/%3E%3C/svg%3E">
  <link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
  <script>
    document.documentElement.dataset.theme = (function () {
      try { return localStorage.getItem('theme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'); }
      catch (e) { return 'light'; }
    })();
    document.documentElement.classList.add('js');
  </script>
</head>
<body data-csrf="<?= e(csrf_token()) ?>" data-base="<?= e(config('base_url')) ?>" data-logged-in="<?= $u ? '1' : '0' ?>">
<div class="bg-blobs" aria-hidden="true"><span class="blob b1"></span><span class="blob b2"></span><span class="blob b3"></span></div>
<div id="read-progress" aria-hidden="true"></div>

<header class="site-header" id="site-header">
  <div class="container nav">
    <a class="brand" href="<?= e(url('index.php')) ?>">
      <span class="brand-mark"><svg viewBox="0 0 32 32" width="26" height="26" aria-hidden="true"><path d="M10 9h6a7 7 0 0 1 0 14h-6z" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/></svg></span>
      <span class="brand-name"><?= e(config('site_name')) ?></span>
    </a>

    <nav class="nav-links" aria-label="Main">
      <a href="<?= e(url('index.php')) ?>">Home</a>
      <?php if ($u && in_array($u['role'], ['admin', 'author'], true)): ?>
        <a href="<?= e(url('dashboard.php')) ?>">Dashboard</a>
      <?php endif; ?>
      <?php if ($u && $u['role'] === 'admin'): ?>
        <a href="<?= e(url('admin/users.php')) ?>">Users</a>
        <a href="<?= e(url('admin/categories.php')) ?>">Categories</a>
      <?php endif; ?>
    </nav>

    <div class="nav-actions">
      <button class="search-trigger" type="button" id="open-palette" aria-label="Search posts">
        <?= icon('search', 16) ?><span class="st-text">Search</span><kbd>Ctrl K</kbd>
      </button>
      <button id="theme-toggle" class="icon-btn" type="button" aria-label="Toggle dark mode">
        <span class="ti-sun"><?= icon('sun', 18) ?></span><span class="ti-moon"><?= icon('moon', 18) ?></span>
      </button>

      <?php if ($u): ?>
        <details class="user-menu">
          <summary aria-label="Account menu">
            <?= avatar($u['username'], 34) ?>
          </summary>
          <div class="menu-panel">
            <div class="menu-head">
              <strong><?= e($u['username']) ?></strong>
              <span class="badge badge-<?= e($u['role']) ?>"><?= e($u['role']) ?></span>
            </div>
            <a href="<?= e(url('author.php?u=' . urlencode($u['username']))) ?>"><?= icon('user', 16) ?> My profile</a>
            <a href="<?= e(url('bookmarks.php')) ?>"><?= icon('bookmark', 16) ?> Saved posts</a>
            <a href="<?= e(url('profile.php')) ?>"><?= icon('edit', 16) ?> Settings</a>
            <form method="post" action="<?= e(url('logout.php')) ?>">
              <?= csrf_field() ?><button type="submit"><?= icon('logout', 16) ?> Log out</button>
            </form>
          </div>
        </details>
      <?php else: ?>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('login.php')) ?>">Log in</a>
        <a class="btn btn-sm" href="<?= e(url('register.php')) ?>">Sign up</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<div id="toasts" aria-live="polite">
<?php foreach ($flashes as $f): ?>
  <div class="toast toast-<?= e($f['type']) ?>"<?= $f['type'] === 'celebrate' ? ' data-confetti' : '' ?>>
    <span class="toast-icon"><?= icon($f['type'] === 'error' ? 'x' : 'check', 16) ?></span>
    <span><?= e($f['msg']) ?></span>
    <button type="button" class="toast-close" aria-label="Dismiss"><?= icon('x', 14) ?></button>
  </div>
<?php endforeach; ?>
</div>

<main class="container page">
