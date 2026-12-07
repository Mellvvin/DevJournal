<?php
require __DIR__ . '/../includes/bootstrap.php';
$user = require_login();

$posts = fetch_posts(['bookmarked_by' => $user['id'], 'limit' => 24])['posts'];

$pageTitle = 'Saved posts';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="section-title"><?= icon('bookmark', 26) ?> Saved posts</h1>
<?php if (!$posts): ?>
  <div class="empty card" data-reveal>
    <div class="empty-art">🔖</div>
    <h3>Nothing saved yet</h3>
    <p class="muted">Tap the bookmark on any post to keep it here for later.</p>
    <a class="btn" href="<?= e(url('index.php')) ?>">Browse posts</a>
  </div>
<?php endif; ?>
<div class="grid grid-3">
  <?php foreach ($posts as $i => $p) { echo post_card($p, $i); } ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
