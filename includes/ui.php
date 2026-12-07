<?php
declare(strict_types=1);

/** Reusable view components. Each one returns HTML so pages stay small. */

function cover_style(string $seed): string {
    $h = hue_for($seed);
    return '--h:' . $h;
}

function tag_chips(array $tags, int $max = 3): string {
    $out = '';
    foreach (array_slice($tags, 0, $max) as $t) {
        $out .= '<a class="tag" href="' . e(url('index.php?tag=' . urlencode($t['slug']))) . '">#' . e($t['name']) . '</a>';
    }
    return $out;
}

/** One post card. $i feeds the staggered reveal animation. */
function post_card(array $p, int $i = 0): string {
    $href = url('post.php?slug=' . urlencode($p['slug']));
    $draft = $p['status'] !== 'published' ? '<span class="badge badge-draft">Draft</span>' : '';
    ob_start(); ?>
<article class="post-card card-fx" data-reveal style="--i:<?= $i ?>;<?= e(cover_style($p['slug'])) ?>">
  <a class="post-card-cover" href="<?= e($href) ?>" tabindex="-1" aria-hidden="true">
    <span class="cover-orb o1"></span><span class="cover-orb o2"></span>
    <?php if ($p['category']): ?><span class="cover-cat"><?= e($p['category']) ?></span><?php endif; ?>
  </a>
  <div class="post-card-body">
    <div class="post-card-tags"><?= $draft ?><?= tag_chips($p['tags'] ?? []) ?></div>
    <h3><a href="<?= e($href) ?>"><?= e($p['title']) ?></a></h3>
    <p class="excerpt"><?= e(excerpt($p['body'], 130)) ?></p>
    <div class="post-card-meta">
      <a class="by" href="<?= e(url('author.php?u=' . urlencode($p['username']))) ?>">
        <?= avatar($p['username'], 26) ?><span><?= e($p['username']) ?></span>
      </a>
      <span class="stat" title="Reading time"><?= icon('clock', 14) ?><?= reading_time($p['body']) ?> min</span>
      <span class="stat" title="Likes"><?= icon('heart', 14) ?><?= (int)$p['like_count'] ?></span>
      <span class="stat" title="Views"><?= icon('eye', 14) ?><?= compact_number((int)$p['views']) ?></span>
    </div>
  </div>
</article>
<?php
    return (string)ob_get_clean();
}

/** Round heart/bookmark toggle button used on cards and posts. */
function toggle_button(string $kind, int $postId, bool $active, int $count = 0, bool $showCount = true): string {
    $label = $kind === 'like' ? 'Like' : 'Save';
    $ic = $kind === 'like' ? 'heart' : 'bookmark';
    return '<button type="button" class="toggle toggle-' . $kind . ($active ? ' is-active' : '')
        . '" data-toggle="' . $kind . '" data-post="' . $postId . '" aria-pressed="' . ($active ? 'true' : 'false')
        . '" aria-label="' . $label . '">' . icon($ic, 20)
        . ($showCount ? '<span class="toggle-count" data-count-value="' . $count . '">' . $count . '</span>' : '')
        . '</button>';
}
