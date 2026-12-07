<?php
require __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin', 'author');

$stats = dashboard_stats($user);

// Authors see only their own posts; admins see everyone's.
$sql = 'SELECT p.id, p.title, p.slug, p.status, p.views, p.featured, p.updated_at, u.username,
               (SELECT COUNT(*) FROM likes l WHERE l.post_id = p.id) AS likes,
               (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comments
          FROM posts p JOIN users u ON u.id = p.user_id';
if ($user['role'] === 'admin') {
    $stmt = db()->query($sql . ' ORDER BY p.updated_at DESC, p.id DESC');
} else {
    $stmt = db()->prepare($sql . ' WHERE p.user_id = ? ORDER BY p.updated_at DESC, p.id DESC');
    $stmt->execute([$user['id']]);
}
$posts = $stmt->fetchAll();

$members = null;
if ($user['role'] === 'admin') {
    $members = db()->query("SELECT role, COUNT(*) AS n FROM users GROUP BY role")->fetchAll(PDO::FETCH_KEY_PAIR);
}
$maxViews = max(1, ...array_map(fn($t) => (int)$t['views'], $stats['top'] ?: [['views' => 1]]));

$pageTitle = 'Dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="row between wrap">
  <div>
    <h1 class="section-title" style="margin-bottom:.2rem"><?= $user['role'] === 'admin' ? 'Site overview' : 'Your dashboard' ?></h1>
    <p class="muted">Welcome back, <?= e($user['username']) ?>.</p>
  </div>
  <a class="btn" href="<?= e(url('post_form.php')) ?>"><?= icon('plus', 16) ?> New post</a>
</div>

<div class="stat-grid">
  <div class="stat-card card-fx" data-reveal style="--i:0"><span class="stat-ic"><?= icon('file', 22) ?></span><div><b data-count="<?= $stats['posts'] ?>">0</b><small>Published</small></div></div>
  <div class="stat-card card-fx" data-reveal style="--i:1"><span class="stat-ic"><?= icon('eye', 22) ?></span><div><b data-count="<?= $stats['views'] ?>">0</b><small>Total views</small></div></div>
  <div class="stat-card card-fx" data-reveal style="--i:2"><span class="stat-ic"><?= icon('heart', 22) ?></span><div><b data-count="<?= $stats['likes'] ?>">0</b><small>Likes</small></div></div>
  <div class="stat-card card-fx" data-reveal style="--i:3"><span class="stat-ic"><?= icon('comment', 22) ?></span><div><b data-count="<?= $stats['comments'] ?>">0</b><small>Comments</small></div></div>
  <?php if ($members !== null): ?>
  <div class="stat-card card-fx" data-reveal style="--i:4"><span class="stat-ic"><?= icon('users', 22) ?></span><div><b data-count="<?= array_sum($members) ?>">0</b><small>Members</small></div></div>
  <?php else: ?>
  <div class="stat-card card-fx" data-reveal style="--i:4"><span class="stat-ic"><?= icon('edit', 22) ?></span><div><b data-count="<?= $stats['drafts'] ?>">0</b><small>Drafts</small></div></div>
  <?php endif; ?>
</div>

<div class="two-col wide-left">
  <section class="card" data-reveal>
    <h2><?= icon('chart', 20) ?> Top posts by views</h2>
    <?php if (!$stats['top']): ?><p class="muted">Publish a post to see it here.</p><?php endif; ?>
    <ul class="bars">
      <?php foreach ($stats['top'] as $i => $t): $pct = max(4, (int)round($t['views'] / $maxViews * 100)); ?>
        <li style="--i:<?= $i ?>">
          <a class="bar-label" href="<?= e(url('post.php?slug=' . urlencode($t['slug']))) ?>"><?= e($t['title']) ?></a>
          <div class="bar"><span style="--w:<?= $pct ?>%"></span></div>
          <span class="bar-num"><?= compact_number((int)$t['views']) ?> <small class="muted"><?= icon('heart', 11) ?> <?= (int)$t['likes'] ?></small></span>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <?php if ($members !== null): ?>
  <section class="card" data-reveal style="--i:1">
    <h2><?= icon('users', 20) ?> Members by role</h2>
    <?php $totalMembers = max(1, array_sum($members)); foreach (['admin', 'author', 'reader'] as $r): $n = (int)($members[$r] ?? 0); ?>
      <div class="role-row">
        <span class="badge badge-<?= $r ?>"><?= $r ?></span>
        <div class="bar thin"><span style="--w:<?= max(3, (int)round($n / $totalMembers * 100)) ?>%"></span></div>
        <b><?= $n ?></b>
      </div>
    <?php endforeach; ?>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/users.php')) ?>">Manage users</a>
  </section>
  <?php else: ?>
  <section class="card" data-reveal style="--i:1">
    <h2><?= icon('star', 20) ?> Tips</h2>
    <ul class="tips">
      <li>Add 2–3 <strong>tags</strong> so readers can find your post.</li>
      <li>Use <code>## Headings</code> to get an automatic table of contents.</li>
      <li>Save as a <strong>draft</strong> and publish when you're ready.</li>
    </ul>
  </section>
  <?php endif; ?>
</div>

<div class="row between wrap" style="margin-top:1.5rem">
  <h2 class="section-title small"><?= $user['role'] === 'admin' ? 'All posts' : 'My posts' ?></h2>
  <input type="search" id="table-filter" placeholder="Filter posts…" aria-label="Filter posts" class="filter">
</div>
<div class="card table-wrap" data-reveal>
<table id="posts-table">
  <thead><tr><th>Title</th><?php if ($user['role'] === 'admin'): ?><th>Author</th><?php endif; ?><th>Status</th><th>Views</th><th>Likes</th><th>Updated</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($posts as $p): ?>
    <tr>
      <td><a href="<?= e(url('post.php?slug=' . urlencode($p['slug']))) ?>"><?= e($p['title']) ?></a><?= $p['featured'] ? ' <span class="badge badge-featured">★</span>' : '' ?></td>
      <?php if ($user['role'] === 'admin'): ?><td><?= e($p['username']) ?></td><?php endif; ?>
      <td><span class="badge badge-<?= e($p['status']) ?>"><?= e($p['status']) ?></span></td>
      <td><?= compact_number((int)$p['views']) ?></td>
      <td><?= (int)$p['likes'] ?></td>
      <td><?= e(fmt_date($p['updated_at'])) ?></td>
      <td class="actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('post_form.php?id=' . (int)$p['id'])) ?>">Edit</a>
        <form method="post" action="<?= e(url('post_delete.php')) ?>" class="inline" data-confirm="Delete this post and its comments?">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
          <button class="btn btn-sm btn-danger" type="submit">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$posts): ?><tr><td colspan="7" class="muted">Nothing here yet. Write your first post.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
