<?php
require __DIR__ . '/../includes/bootstrap.php';
if (current_user()) { redirect('index.php'); }

$error = '';
$next = (string)($_GET['next'] ?? $_POST['next'] ?? '');
// Only allow same-site relative redirects.
$safeNext = ($next !== '' && $next[0] === '/' && !str_starts_with($next, '//')) ? $next : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $ident = trim((string)($_POST['identifier'] ?? ''));
    $pass  = (string)($_POST['password'] ?? '');

    $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE username = ? OR email = ?');
    $stmt->execute([$ident, $ident]);
    $row = $stmt->fetch();

    // Always run a hash comparison so timing does not reveal whether the user exists.
    $hash = $row['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
    if (password_verify($pass, $hash) && $row) {
        if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($pass, PASSWORD_DEFAULT), $row['id']]);
        }
        login_user((int)$row['id']);
        if ($safeNext !== '') {
            header('Location: ' . $safeNext);
            exit;
        }
        redirect('index.php');
    }
    $error = 'Invalid username/email or password.';
}

$pageTitle = 'Log in';
require __DIR__ . '/../includes/header.php';
?>
<div class="card narrow">
  <h1>Log in</h1>
  <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($safeNext) ?>">
    <label>Username or email <input name="identifier" required autofocus></label>
    <label>Password <input type="password" name="password" required></label>
    <button class="btn" type="submit">Log in</button>
  </form>
  <p class="muted">No account? <a href="<?= e(url('register.php')) ?>">Sign up</a></p>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
