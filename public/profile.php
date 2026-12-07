<?php
require __DIR__ . '/../includes/bootstrap.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'bio') {
        $bio = trim((string)($_POST['bio'] ?? ''));
        if (mb_strlen($bio) > 280) {
            flash('error', 'Bio must be 280 characters or fewer.');
        } else {
            db()->prepare('UPDATE users SET bio = ? WHERE id = ?')->execute([$bio, $user['id']]);
            flash('success', 'Profile updated.');
        }
    } elseif ($action === 'password') {
        $current = (string)($_POST['current'] ?? '');
        $new     = (string)($_POST['new'] ?? '');
        $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $hash = (string)$stmt->fetchColumn();
        if (!password_verify($current, $hash)) {
            flash('error', 'Your current password is incorrect.');
        } elseif (strlen($new) < 8) {
            flash('error', 'The new password must be at least 8 characters.');
        } else {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            flash('success', 'Password changed.');
        }
    }
    redirect('profile.php');
}

$pageTitle = 'Settings';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="section-title">Settings</h1>
<div class="two-col">
  <section class="card" data-reveal>
    <h2>Public profile</h2>
    <form method="post" class="stack">
      <?= csrf_field() ?><input type="hidden" name="action" value="bio">
      <label>Username <input value="<?= e($user['username']) ?>" disabled></label>
      <label for="bio">Bio</label>
      <textarea id="bio" name="bio" rows="4" maxlength="280" data-counter="#bio-count" placeholder="Tell readers a little about yourself"><?= e($user['bio']) ?></textarea>
      <div class="row between"><span id="bio-count" class="muted">0 / 280</span><button class="btn" type="submit">Save profile</button></div>
    </form>
  </section>

  <section class="card" data-reveal style="--i:1">
    <h2>Change password</h2>
    <form method="post" class="stack">
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <label>Current password <input type="password" name="current" required autocomplete="current-password"></label>
      <label>New password <input type="password" name="new" required minlength="8" autocomplete="new-password"></label>
      <button class="btn" type="submit">Update password</button>
    </form>
  </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
