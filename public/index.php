<?php
require __DIR__ . '/../includes/bootstrap.php';

$q       = trim((string)($_GET['q'] ?? ''));
$cat     = trim((string)($_GET['category'] ?? ''));
$tag     = trim((string)($_GET['tag'] ?? ''));
$sort    = in_array($_GET['sort'] ?? '', ['views', 'likes'], true) ? $_GET['sort'] : 'new';
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = (int)config('per_page');

$filtering = ($q !== '' || $cat !== '' || $tag !== '' || $sort !== 'new');

// Featured hero card: only on the unfiltered first page.
$featured = null;
if (!$filtering && $page === 1) {
    $f = fetch_posts(['featured' => true, 'limit' => 1])['posts'];
    $featured = $f[0] ?? null;
}

$result = fetch_posts([
    'q' => $q, 'category' => $cat, 'tag' => $tag, 'order' => $sort,
    'exclude_id' => $featured['id'] ?? null,
    'limit' => $perPage, 'offset' => ($page - 1) * $perPage,
]);
$posts = $result['posts'];
$total = $result['total'];
$pages = max(1, (int)ceil($total / $perPage));
if ($page > $pages) {            // out-of-range page: show the last one
    $page = $pages;
    $posts = fetch_posts(['q' => $q, 'category' => $cat, 'tag' => $tag, 'order' => $sort,
                          'exclude_id' => $featured['id'] ?? null,
                          'limit' => $perPage, 'offset' => ($page - 1) * $perPage])['posts'];
}

$cats     = db()->query('SELECT name, slug FROM categories ORDER BY name')->fetchAll();
$trending = fetch_posts(['order' => 'views', 'limit' => 5])['posts'];
$tags     = popular_tags(14);
$counts   = site_counts();

$qs = function (array $over) use ($q, $cat, $tag, $sort, $page) {
    $params = array_merge(['q' => $q, 'category' => $cat, 'tag' => $tag, 'sort' => $sort === 'new' ? '' : $sort, 'page' => $page], $over);
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null && $v !== 1);
    return url('index.php') . ($params ? '?' . http_build_query($params) : '');
};

$pageTitle = 'Home';
require __DIR__ . '/../includes/header.php';
?>
<?php if (!$filtering && $page === 1): ?>
<section class="hero" data-reveal>
  <div class="hero-grid" aria-hidden="true"></div>
  <p class="eyebrow"><?= icon('flame', 14) ?> Fresh from the community</p>
  <h1>Write about <span class="typed" data-words='["code that ships","ideas worth sharing","what you just learned","things you wish you knew"]'>code that ships</span><span class="caret"></span></h1>
  <p class="lead">Tutorials, notes and honest lessons from developers. Read, like, save, and join the conversation.</p>
  <div class="hero-cta">
    <?php if (current_user() && in_array(current_user()['role'], ['admin', 'author'], true)): ?>
      <a class="btn btn-lg" href="<?= e(url('post_form.php')) ?>"><?= icon('edit', 18) ?> Write a post</a>
    <?php elseif (!current_user()): ?>
      <a class="btn btn-lg" href="<?= e(url('register.php')) ?>">Join for free <?= icon('arrow', 18) ?></a>
    <?php endif; ?>
    <button class="btn btn-ghost btn-lg" type="button" data-open-palette><?= icon('search', 18) ?> Search the blog</button>
  </div>
  <dl class="hero-stats">
    <div><dt><span data-count="<?= $counts['posts'] ?>">0</span></dt><dd>Posts</dd></div>
    <div><dt><span data-count="<?= $counts['authors'] ?>">0</span></dt><dd>Authors</dd></div>
    <div><dt><span data-count="<?= $counts['readers'] ?>">0</span></dt><dd>Members</dd></div>
  </dl>
</section>
<?php endif; ?>

<?php if ($featured): ?>
<div class="featured card-fx tilt" data-reveal style="<?= e(cover_style($featured['slug'])) ?>">
  <span class="featured-badge"><?= icon('star', 14) ?> Featured</span>
  <span class="featured-orb o1"></span><span class="featured-orb o2"></span>
  <div class="featured-body">
    <div class="post-card-tags"><?= tag_chips($featured['tags'] ?? [], 3) ?></div>
    <h2><a class="stretched" href="<?= e(url('post.php?slug=' . urlencode($featured['slug']))) ?>"><?= e($featured['title']) ?></a></h2>
    <p><?= e(excerpt($featured['body'], 190)) ?></p>
    <div class="post-card-meta light">
      <span class="by"><?= avatar($featured['username'], 28) ?><span><?= e($featured['username']) ?></span></span>
      <span class="stat"><?= icon('clock', 14) ?><?= reading_time($featured['body']) ?> min read</span>
      <span class="stat"><?= icon('heart', 14) ?><?= (int)$featured['like_count'] ?></span>
      <span class="stat"><?= icon('eye', 14) ?><?= compact_number((int)$featured['views']) ?></span>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="layout">
  <section class="feed" id="feed">
    <div class="filter-bar">
      <div class="chips">
        <a class="chip <?= $cat === '' ? 'active' : '' ?>" href="<?= e($qs(['category' => '', 'page' => 1])) ?>">All</a>
        <?php foreach ($cats as $c): ?>
          <a class="chip <?= $cat === $c['slug'] ? 'active' : '' ?>" href="<?= e($qs(['category' => $c['slug'], 'page' => 1])) ?>"><?= e($c['name']) ?></a>
        <?php endforeach; ?>
      </div>
      <div class="sorts" role="group" aria-label="Sort posts">
        <a class="<?= $sort === 'new' ? 'active' : '' ?>" href="<?= e($qs(['sort' => '', 'page' => 1])) ?>">Latest</a>
        <a class="<?= $sort === 'views' ? 'active' : '' ?>" href="<?= e($qs(['sort' => 'views', 'page' => 1])) ?>">Popular</a>
        <a class="<?= $sort === 'likes' ? 'active' : '' ?>" href="<?= e($qs(['sort' => 'likes', 'page' => 1])) ?>">Most liked</a>
      </div>
    </div>

    <?php if ($q !== '' || $tag !== ''): ?>
      <div class="active-filters">
        <?php if ($q !== ''): ?><a class="pill" href="<?= e($qs(['q' => '', 'page' => 1])) ?>">Search: “<?= e($q) ?>” <?= icon('x', 12) ?></a><?php endif; ?>
        <?php if ($tag !== ''): ?><a class="pill" href="<?= e($qs(['tag' => '', 'page' => 1])) ?>">#<?= e($tag) ?> <?= icon('x', 12) ?></a><?php endif; ?>
        <span class="muted"><?= $total ?> result<?= $total === 1 ? '' : 's' ?></span>
      </div>
    <?php endif; ?>

    <?php if (!$posts && !$featured): ?>
      <div class="empty card"><div class="empty-art">🔍</div><h3>Nothing here yet</h3><p class="muted">Try a different search, category or tag.</p></div>
    <?php endif; ?>

    <div class="grid">
      <?php foreach ($posts as $i => $p) { echo post_card($p, $i); } ?>
    </div>

    <?php if ($pages > 1): ?>
    <nav class="pager" aria-label="Pagination">
      <a class="btn btn-ghost btn-sm <?= $page <= 1 ? 'disabled' : '' ?>" href="<?= e($qs(['page' => max(1, $page - 1)])) ?>">← Newer</a>
      <span class="pager-dots">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
          <a class="dot <?= $i === $page ? 'active' : '' ?>" href="<?= e($qs(['page' => $i])) ?>" aria-label="Page <?= $i ?>"><?= $i ?></a>
        <?php endfor; ?>
      </span>
      <a class="btn btn-ghost btn-sm <?= $page >= $pages ? 'disabled' : '' ?>" href="<?= e($qs(['page' => min($pages, $page + 1)])) ?>">Older →</a>
    </nav>
    <?php endif; ?>
  </section>

  <aside class="sidebar">
    <div class="card side-card" data-reveal>
      <h4><?= icon('flame', 16) ?> Trending now</h4>
      <ol class="trending">
        <?php foreach ($trending as $i => $t): ?>
          <li>
            <span class="rank"><?= $i + 1 ?></span>
            <a href="<?= e(url('post.php?slug=' . urlencode($t['slug']))) ?>">
              <?= e($t['title']) ?>
              <small class="muted"><?= compact_number((int)$t['views']) ?> views</small>
            </a>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>

    <?php if ($tags): ?>
    <div class="card side-card" data-reveal style="--i:1">
      <h4>Popular topics</h4>
      <div class="tag-cloud">
        <?php foreach ($tags as $t): ?>
          <a class="tag <?= $tag === $t['slug'] ? 'active' : '' ?>" href="<?= e(url('index.php?tag=' . urlencode($t['slug']))) ?>">#<?= e($t['name']) ?> <small><?= (int)$t['n'] ?></small></a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php if (!current_user()): ?>
    <div class="card side-card cta-card" data-reveal style="--i:2">
      <h4>Join the community</h4>
      <p>Create a free account to like, save and comment on posts.</p>
      <a class="btn btn-block" href="<?= e(url('register.php')) ?>">Create account</a>
    </div>
    <?php endif; ?>
  </aside>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
