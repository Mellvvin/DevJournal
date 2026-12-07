<?php
require __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin', 'author');

$id   = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$post = null;
if ($id) {
    $stmt = db()->prepare('SELECT * FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    $post = $stmt->fetch();
    if (!$post) {
        http_response_code(404);
        render_error('404 – Not found', 'That post does not exist.');
    }
    // Ownership check: authors may only touch their own posts.
    if (!can_edit_post($post)) {
        http_response_code(403);
        render_error('403 – Forbidden', 'You can only edit your own posts.');
    }
}

$cats   = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$errors = [];
$form = [
    'title'       => $post['title'] ?? '',
    'body'        => $post['body'] ?? '',
    'category_id' => $post['category_id'] ?? '',
    'status'      => $post['status'] ?? 'draft',
    'tags'        => $post ? post_tag_names((int)$post['id']) : '',
    'featured'    => (int)($post['featured'] ?? 0),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $form['title']       = trim((string)($_POST['title'] ?? ''));
    $form['body']        = trim((string)($_POST['body'] ?? ''));
    $form['category_id'] = (string)($_POST['category_id'] ?? '');
    $form['status']      = ($_POST['status'] ?? '') === 'published' ? 'published' : 'draft';
    $form['tags']        = trim((string)($_POST['tags'] ?? ''));
    // Only admins can feature a post; for everyone else the flag is left as it was.
    $form['featured']    = $user['role'] === 'admin' ? (int)!empty($_POST['featured']) : $form['featured'];

    if ($form['title'] === '' || mb_strlen($form['title']) > 200) {
        $errors[] = 'Title is required (max 200 characters).';
    }
    if ($form['body'] === '') {
        $errors[] = 'Post body cannot be empty.';
    }
    $catId = null;
    if ($form['category_id'] !== '') {
        $valid = array_map('intval', array_column($cats, 'id'));
        if (!in_array((int)$form['category_id'], $valid, true)) {
            $errors[] = 'Choose a valid category.';
        } else {
            $catId = (int)$form['category_id'];
        }
    }

    if (!$errors) {
        $now = date('Y-m-d H:i:s');
        $celebrate = false;
        if ($post) {
            $slug = $post['title'] === $form['title'] ? $post['slug'] : unique_post_slug($form['title'], (int)$post['id']);
            // Keep the original publish time; set it the first time a post goes live.
            $publishedAt = $form['status'] === 'published' ? ($post['published_at'] ?: $now) : $post['published_at'];
            $celebrate = $form['status'] === 'published' && $post['status'] !== 'published';
            db()->prepare('UPDATE posts SET title=?, slug=?, body=?, category_id=?, status=?, featured=?, published_at=?, updated_at=? WHERE id=?')
                ->execute([$form['title'], $slug, $form['body'], $catId, $form['status'], $form['featured'], $publishedAt, $now, $post['id']]);
            $postId = (int)$post['id'];
        } else {
            $slug = unique_post_slug($form['title']);
            db()->prepare('INSERT INTO posts (user_id, category_id, title, slug, body, status, featured, published_at, created_at, updated_at)
                           VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([$user['id'], $catId, $form['title'], $slug, $form['body'], $form['status'], $form['featured'],
                           $form['status'] === 'published' ? $now : null, $now, $now]);
            $postId = (int)db()->lastInsertId();
            $celebrate = $form['status'] === 'published';
        }
        sync_tags($postId, $form['tags']);

        if ($celebrate) {
            flash('celebrate', 'Published! Your post is live.');
        } else {
            flash('success', $post ? 'Post updated.' : 'Draft saved.');
        }
        redirect($form['status'] === 'published' ? 'post.php?slug=' . urlencode($slug) : 'dashboard.php');
    }
}

$pageTitle = $post ? 'Edit post' : 'New post';
require __DIR__ . '/../includes/header.php';
?>
<form method="post" class="editor" id="editor-form">
  <?= csrf_field() ?>
  <?php if ($post): ?><input type="hidden" name="id" value="<?= (int)$post['id'] ?>"><?php endif; ?>

  <div class="row between wrap">
    <h1 class="section-title" style="margin:0"><?= $post ? 'Edit post' : 'Write a new post' ?></h1>
    <div class="row">
      <a class="btn btn-ghost" href="<?= e(url('dashboard.php')) ?>">Cancel</a>
      <button class="btn" type="submit"><?= icon('check', 16) ?> Save</button>
    </div>
  </div>

  <?php foreach ($errors as $er): ?><div class="flash flash-error"><?= e($er) ?></div><?php endforeach; ?>

  <div class="editor-grid">
    <div class="editor-main">
      <input class="title-input" name="title" value="<?= e($form['title']) ?>" maxlength="200" required placeholder="Post title" aria-label="Title">

      <div class="md-toolbar" role="toolbar" aria-label="Formatting">
        <button type="button" data-md="bold" title="Bold"><b>B</b></button>
        <button type="button" data-md="italic" title="Italic"><i>I</i></button>
        <button type="button" data-md="h2" title="Heading">H</button>
        <button type="button" data-md="code" title="Inline code">&lt;/&gt;</button>
        <button type="button" data-md="codeblock" title="Code block">{ }</button>
        <button type="button" data-md="list" title="List">•</button>
        <button type="button" data-md="quote" title="Quote">❝</button>
        <button type="button" data-md="link" title="Link">🔗</button>
        <span class="spacer"></span>
        <span id="word-count" class="muted">0 words</span>
      </div>

      <div class="split">
        <textarea id="md-body" name="body" rows="22" required placeholder="Write in Markdown…&#10;&#10;## A heading&#10;Some **bold** text and a `code` snippet."><?= e($form['body']) ?></textarea>
        <div class="preview-pane">
          <div class="preview-label">Live preview <span id="preview-time" class="muted"></span></div>
          <div class="prose" id="md-preview"><p class="muted">Your preview will appear here…</p></div>
        </div>
      </div>
    </div>

    <aside class="editor-side card">
      <label>Status
        <select name="status">
          <option value="draft" <?= $form['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
          <option value="published" <?= $form['status'] === 'published' ? 'selected' : '' ?>>Published</option>
        </select>
      </label>
      <label>Category
        <select name="category_id">
          <option value="">None</option>
          <?php foreach ($cats as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= (string)$form['category_id'] === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Tags <small class="muted">(comma separated, max 5)</small>
        <input name="tags" id="tags-input" value="<?= e($form['tags']) ?>" placeholder="php, mysql, security" autocomplete="off">
      </label>
      <div id="tags-preview" class="tag-cloud"></div>
      <?php if ($user['role'] === 'admin'): ?>
        <label class="check"><input type="checkbox" name="featured" value="1" <?= $form['featured'] ? 'checked' : '' ?>> Feature on the home page</label>
      <?php endif; ?>
      <p class="muted small">Markdown supported: headings, <b>bold</b>, <i>italic</i>, lists, quotes, links and code blocks.</p>
    </aside>
  </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
