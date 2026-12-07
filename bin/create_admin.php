<?php
// Usage: php bin/create_admin.php <username> <email> <password>
// Creates (or promotes) an admin account. CLI only.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../includes/db.php';

[$script, $username, $email, $password] = array_pad($argv, 4, null);
if (!$username || !$email || !$password) {
    fwrite(STDERR, "Usage: php bin/create_admin.php <username> <email> <password>\n");
    exit(1);
}
if (strlen($password) < 8) {
    fwrite(STDERR, "Password must be at least 8 characters.\n");
    exit(1);
}
$stmt = db()->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
$stmt->execute([$username, $email]);
if ($row = $stmt->fetch()) {
    db()->prepare("UPDATE users SET role = 'admin', password_hash = ? WHERE id = ?")
        ->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
    echo "Existing user promoted to admin.\n";
} else {
    db()->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, 'admin')")
        ->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT)]);
    echo "Admin created.\n";
}
