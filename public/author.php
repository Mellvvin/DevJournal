<?php
require __DIR__ . '/../includes/bootstrap.php';

$stmt = db()->prepare('SELECT id, username, role, bio, created_at FROM users WHERE username = ?');
$stmt->execute([(string)($_GET['u'] ?? '')]);
$profile = $stmt->fetch();
if (!$profile) {
    http_response_code(404);
    render_error('404 – Not found', 'No such member.');
}

$stats = author_stats((int)$profile['id']);
$posts = fetch_posts(['author_id' => $profile['id'], 'limit' => 12])['posts'];
$me = current_user();
$isMe = $me && (int)$me['id'] === (int)$profile['id'];

$pageTitle = $profile['username'];
require __DIR__ . '/../includes/header.php';
?>
<section class="profile-head card" data-reveal style="--h:<?= hue_for($profile['username']) ?>">
  <div class="profile-banner"></div>
  <div class="profile-main">
    <div class="profile-avatar"><?= avatar($profile['username'], 96) ?></div>
    <div class="profile-info">
      <h1><?= e($profile['username']) ?> <span class="badge badge-<?= e($profile['role']) ?>"><?= e($profile['role']) ?></span></h1>
      <p class="muted"><?= e($profile['bio'] !== '' ? $profile['bio'] : 'This member has not written a bio yet.') ?></p>
      <p class="muted small">Joined <?= e(fmt_date($profile['created_at'])) ?></p>
    </div>
    <?php if ($isMe): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('profile.php')) ?>"><?= icon('edit', 14) ?> Edit profile</a><?php endif; ?>
  </div>
  <dl class="stat-row">
    <div><dt><span data-count="<?= $stats['posts'] ?>">0</span></dt><dd>Posts</dd></div>
    <div><dt><span data-count="<?= $stats['views'] ?>">0</span></dt><dd>Views</dd></div>
    <div><dt><span data-count="<?= $stats['likes'] ?>">0</span></dt><dd>Likes</dd></div>
  </dl>
</section>

<h2 class="section-title">Posts by <?= e($profile['username']) ?></h2>
<?php if (!$posts): ?>
  <div class="empty card"><div class="empty-art">✍️</div><h3>No posts yet</h3><p class="muted">Check back soon.</p></div>
<?php endif; ?>
<div class="grid grid-3">
  <?php foreach ($posts as $i => $p) { echo post_card($p, $i); } ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
