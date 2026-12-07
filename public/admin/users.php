<?php
require __DIR__ . '/../../includes/bootstrap.php';
$admin = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $targetId = (int)($_POST['id'] ?? 0);
    $action   = (string)($_POST['action'] ?? '');

    if ($targetId === (int)$admin['id']) {
        flash('error', 'You cannot change or delete your own account here.');
    } elseif ($action === 'role') {
        $role = (string)($_POST['role'] ?? '');
        if (in_array($role, ROLES, true)) {
            db()->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $targetId]);
            flash('success', 'Role updated.');
        }
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM users WHERE id = ?')->execute([$targetId]);
        flash('success', 'User deleted (their posts and comments were removed too).');
    }
    redirect('admin/users.php');
}

$users = db()->query(
    'SELECT u.id, u.username, u.email, u.role, u.created_at,
            (SELECT COUNT(*) FROM posts p WHERE p.user_id = u.id) AS post_count
       FROM users u ORDER BY u.created_at DESC, u.id DESC')->fetchAll();

$pageTitle = 'Manage users';
require __DIR__ . '/../../includes/header.php';
?>
<h1>Users</h1>
<div class="card table-wrap">
<table>
  <thead><tr><th>Username</th><th>Email</th><th>Role</th><th>Posts</th><th>Joined</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($users as $row): $self = (int)$row['id'] === (int)$admin['id']; ?>
    <tr>
      <td><?= e($row['username']) ?><?= $self ? ' <small class="muted">(you)</small>' : '' ?></td>
      <td><?= e($row['email']) ?></td>
      <td>
        <?php if ($self): ?>
          <span class="badge badge-admin">admin</span>
        <?php else: ?>
          <form method="post" class="inline">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
            <input type="hidden" name="action" value="role">
            <select name="role" data-autosubmit>
              <?php foreach (ROLES as $r): ?>
                <option value="<?= e($r) ?>" <?= $row['role'] === $r ? 'selected' : '' ?>><?= e($r) ?></option>
              <?php endforeach; ?>
            </select>
          </form>
        <?php endif; ?>
      </td>
      <td><?= (int)$row['post_count'] ?></td>
      <td><?= e(fmt_date($row['created_at'])) ?></td>
      <td>
        <?php if (!$self): ?>
        <form method="post" class="inline" data-confirm="Delete <?= e($row['username']) ?> and all their content?">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
          <input type="hidden" name="action" value="delete">
          <button class="btn btn-sm btn-danger" type="submit">Delete</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
