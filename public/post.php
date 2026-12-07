<?php
require __DIR__ . '/../includes/bootstrap.php';

$slug = (string)($_GET['slug'] ?? '');
$stmt = db()->prepare(
    'SELECT p.*, u.username, u.bio, c.name AS category, c.slug AS category_slug
       FROM posts p JOIN users u ON u.id = p.user_id
  LEFT JOIN categories c ON c.id = p.category_id
      WHERE p.slug = ?');
$stmt->execute([$slug]);
$post = $stmt->fetch();

// Drafts are visible only to people who may edit them.
if (!$post || ($post['status'] !== 'published' && !can_edit_post($post))) {
    http_response_code(404);
    render_error('404 – Not found', 'That post does not exist.');
}
$postId = (int)$post['id'];
$user = current_user();

// Post a comment (any logged-in user).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $user = require_login();
    $body = trim((string)($_POST['body'] ?? ''));
    if ($body === '' || mb_strlen($body) > 1000) {
        flash('error', 'Comments must be between 1 and 1000 characters.');
    } elseif ($post['status'] !== 'published') {
        flash('error', 'You cannot comment on a draft.');
    } else {
        db()->prepare('INSERT INTO comments (post_id, user_id, body) VALUES (?, ?, ?)')
            ->execute([$postId, $user['id'], $body]);
        flash('success', 'Comment added.');
    }
    redirect('post.php?slug=' . urlencode($post['slug']) . '#comments');
}

// Count one view per visitor session (and never the author's own visits).
if ($post['status'] === 'published' && (!$user || (int)$user['id'] !== (int)$post['user_id'])
    && empty($_SESSION['viewed'][$postId])) {
    db()->prepare('UPDATE posts SET views = views + 1 WHERE id = ?')->execute([$postId]);
    $_SESSION['viewed'][$postId] = true;
    $post['views'] = (int)$post['views'] + 1;
}

$md = render_markdown($post['body']);
$cstmt = db()->prepare(
    'SELECT cm.*, u.username FROM comments cm JOIN users u ON u.id = cm.user_id
      WHERE cm.post_id = ? ORDER BY cm.created_at ASC, cm.id ASC');
$cstmt->execute([$postId]);
$comments = $cstmt->fetchAll();

$tags = attach_tags([['id' => $postId]])[0]['tags'];
$likeCount = (int)db()->query('SELECT COUNT(*) FROM likes WHERE post_id = ' . $postId)->fetchColumn();
$liked = $bookmarked = false;
if ($user) {
    $l = db()->prepare('SELECT COUNT(*) FROM likes WHERE post_id = ? AND user_id = ?');
    $l->execute([$postId, $user['id']]);
    $liked = (bool)$l->fetchColumn();
    $b = db()->prepare('SELECT COUNT(*) FROM bookmarks WHERE post_id = ? AND user_id = ?');
    $b->execute([$postId, $user['id']]);
    $bookmarked = (bool)$b->fetchColumn();
}
$related = related_posts($post, 3);
$author = author_stats((int)$post['user_id']);

$pageTitle = $post['title'];
$metaDesc = excerpt($post['body'], 155);
require __DIR__ . '/../includes/header.php';
?>
<header class="post-hero" style="<?= e(cover_style($post['slug'])) ?>">
  <span class="featured-orb o1"></span><span class="featured-orb o2"></span>
  <div class="post-hero-inner">
    <div class="post-card-tags">
      <?php if ($post['status'] !== 'published'): ?><span class="badge badge-draft">Draft</span><?php endif; ?>
      <?php if ($post['category']): ?><a class="tag solid" href="<?= e(url('index.php?category=' . urlencode($post['category_slug']))) ?>"><?= e($post['category']) ?></a><?php endif; ?>
      <?= tag_chips($tags, 5) ?>
    </div>
    <h1><?= e($post['title']) ?></h1>
    <div class="post-meta">
      <a class="by" href="<?= e(url('author.php?u=' . urlencode($post['username']))) ?>">
        <?= avatar($post['username'], 40) ?>
        <span><strong><?= e($post['username']) ?></strong><small><?= e(fmt_date($post['published_at'] ?? $post['created_at'])) ?></small></span>
      </a>
      <span class="stat"><?= icon('clock', 15) ?><?= reading_time($post['body']) ?> min read</span>
      <span class="stat"><?= icon('eye', 15) ?><?= compact_number((int)$post['views']) ?> views</span>
    </div>
  </div>
</header>

<div class="post-layout">
  <aside class="post-aside">
    <div class="aside-sticky">
      <div class="actions">
        <?= toggle_button('like', $postId, $liked, $likeCount) ?>
        <?= toggle_button('bookmark', $postId, $bookmarked, 0, false) ?>
        <button type="button" class="toggle" id="share-btn" aria-label="Copy link"><?= icon('share', 20) ?></button>
        <?php if (can_edit_post($post)): ?>
          <a class="toggle" href="<?= e(url('post_form.php?id=' . $postId)) ?>" aria-label="Edit post"><?= icon('edit', 20) ?></a>
        <?php endif; ?>
      </div>
      <?php if (count($md['toc']) > 1): ?>
      <nav class="toc" aria-label="Table of contents">
                <?php foreach ($md['toc'] as $t): ?>
          <a href="#<?= e($t['id']) ?>" data-toc class="lvl<?= (int)$t['level'] ?>"><?= e(preg_replace('/[*`]/', '', $t['text'])) ?></a>
        <?php endforeach; ?>
      </nav>
      <?php endif; ?>
    </div>
  </aside>

  <article class="post-main">
    <div class="prose" id="post-body"><?= $md['html'] ?></div>

    <div class="author-card card">
      <a href="<?= e(url('author.php?u=' . urlencode($post['username']))) ?>"><?= avatar($post['username'], 56) ?></a>
      <div>
        <h4>Written by <a href="<?= e(url('author.php?u=' . urlencode($post['username']))) ?>"><?= e($post['username']) ?></a></h4>
        <p class="muted"><?= e($post['bio'] !== '' ? $post['bio'] : 'Writes on ' . config('site_name') . '.') ?></p>
        <p class="muted small"><?= $author['posts'] ?> posts · <?= compact_number($author['views']) ?> views · <?= $author['likes'] ?> likes</p>
      </div>
    </div>

    <section id="comments" class="comments card">
      <h2><?= icon('comment', 20) ?> Comments <span class="muted">(<?= count($comments) ?>)</span></h2>
      <?php foreach ($comments as $cm): ?>
        <div class="comment" data-reveal>
          <?= avatar($cm['username'], 36) ?>
          <div class="comment-main">
            <div class="meta"><strong><?= e($cm['username']) ?></strong> · <span title="<?= e($cm['created_at']) ?>"><?= e(time_ago($cm['created_at'])) ?></span></div>
            <p><?= nl2br(e($cm['body'])) ?></p>
            <?php if (can_delete_comment($cm)): ?>
              <form method="post" action="<?= e(url('comment_delete.php')) ?>" class="inline" data-confirm="Delete this comment?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$cm['id'] ?>">
                <input type="hidden" name="slug" value="<?= e($post['slug']) ?>">
                <button class="btn-link danger" type="submit">Delete</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (!$comments): ?><p class="muted">No comments yet. Start the conversation.</p><?php endif; ?>

      <?php if ($user && $post['status'] === 'published'): ?>
        <form method="post" class="stack comment-form">
          <?= csrf_field() ?>
          <label for="body">Add a comment</label>
          <textarea id="body" name="body" rows="3" maxlength="1000" required data-counter="#body-count" placeholder="Share your thoughts…"></textarea>
          <div class="row between"><span id="body-count" class="muted">0 / 1000</span><button class="btn" type="submit">Post comment</button></div>
        </form>
      <?php elseif (!$user): ?>
        <p><a href="<?= e(url('login.php?next=' . urlencode($_SERVER['REQUEST_URI']))) ?>">Log in</a> to join the discussion.</p>
      <?php endif; ?>
    </section>

    <?php if ($related): ?>
    <section class="related">
      <h2>Keep reading</h2>
      <div class="grid">
        <?php foreach ($related as $i => $r) { echo post_card($r, $i); } ?>
      </div>
    </section>
    <?php endif; ?>
  </article>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
