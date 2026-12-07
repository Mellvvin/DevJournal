<?php
require __DIR__ . '/../../includes/bootstrap.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'add') {
        $name = trim((string)($_POST['name'] ?? ''));
        $slug = slugify($name);
        if ($name === '' || mb_strlen($name) > 60) {
            flash('error', 'Category name is required (max 60 characters).');
        } else {
            $exists = db()->prepare('SELECT COUNT(*) FROM categories WHERE slug = ?');
            $exists->execute([$slug]);
            if ((int)$exists->fetchColumn() > 0) {
                flash('error', 'That category already exists.');
            } else {
                db()->prepare('INSERT INTO categories (name, slug) VALUES (?, ?)')->execute([$name, $slug]);
                flash('success', 'Category added.');
            }
        }
    } elseif ($action === 'delete') {
        // Posts keep existing; their category becomes NULL (ON DELETE SET NULL).
        db()->prepare('DELETE FROM categories WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        flash('success', 'Category deleted.');
    }
    redirect('admin/categories.php');
}

$cats = db()->query(
    'SELECT c.id, c.name, c.slug, (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id) AS n
       FROM categories c ORDER BY c.name')->fetchAll();

$pageTitle = 'Categories';
require __DIR__ . '/../../includes/header.php';
?>
<h1>Categories</h1>
<div class="card">
  <form method="post" class="row">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <input name="name" placeholder="New category name" maxlength="60" required>
    <button class="btn" type="submit">Add</button>
  </form>
</div>
<div class="card table-wrap">
<table>
  <thead><tr><th>Name</th><th>Slug</th><th>Posts</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($cats as $c): ?>
    <tr>
      <td><?= e($c['name']) ?></td><td><code><?= e($c['slug']) ?></code></td><td><?= (int)$c['n'] ?></td>
      <td>
        <form method="post" class="inline" data-confirm="Delete this category? Posts will become uncategorised.">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <button class="btn btn-sm btn-danger" type="submit">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
