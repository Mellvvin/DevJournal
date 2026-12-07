<?php
require __DIR__ . '/../includes/bootstrap.php';
if (current_user()) { redirect('index.php'); }

$errors = [];
$old = ['username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $pass     = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm'] ?? '');
    $old = ['username' => $username, 'email' => $email];

    if (!preg_match('/^[A-Za-z0-9_]{3,40}$/', $username)) {
        $errors[] = 'Username must be 3-40 characters: letters, numbers, underscore.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($pass) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($pass !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    if (!$errors) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$username, $email]);
        if ((int)$stmt->fetchColumn() > 0) {
            $errors[] = 'That username or email is already registered.';
        }
    }
    if (!$errors) {
        // Everyone self-registers as a reader; only an admin can promote.
        db()->prepare('INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)')
            ->execute([$username, $email, password_hash($pass, PASSWORD_DEFAULT), 'reader']);
        login_user((int)db()->lastInsertId());
        flash('success', 'Welcome aboard, ' . $username . '!');
        redirect('index.php');
    }
}

$pageTitle = 'Sign up';
require __DIR__ . '/../includes/header.php';
?>
<div class="card narrow">
  <h1>Create an account</h1>
  <?php foreach ($errors as $er): ?><div class="flash flash-error"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <label>Username <input name="username" value="<?= e($old['username']) ?>" required minlength="3" maxlength="40"></label>
    <label>Email <input type="email" name="email" value="<?= e($old['email']) ?>" required></label>
    <label>Password <input type="password" name="password" required minlength="8"></label>
    <label>Confirm password <input type="password" name="confirm" required minlength="8"></label>
    <button class="btn" type="submit">Sign up</button>
  </form>
  <p class="muted">Already registered? <a href="<?= e(url('login.php')) ?>">Log in</a></p>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
