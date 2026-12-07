<?php
declare(strict_types=1);

/* Role-based access control.
 *   admin  - everything: manage users/roles/categories, edit or delete any post/comment
 *   author - create posts, manage only their own posts, comment
 *   reader - read and comment
 */
const ROLES = ['admin', 'author', 'reader'];

function start_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
    }
}

function current_user(): ?array {
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['uid'])) {
            // Re-read from DB each request so role changes take effect immediately.
            $stmt = db()->prepare('SELECT id, username, email, role, bio FROM users WHERE id = ?');
            $stmt->execute([$_SESSION['uid']]);
            $user = $stmt->fetch() ?: null;
            if ($user === null) {
                unset($_SESSION['uid']);
            }
        }
    }
    return $user;
}

function login_user(int $id): void {
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
}

function logout_user(): void {
    $_SESSION = [];
    session_destroy();
}

function has_role(string ...$roles): bool {
    $u = current_user();
    return $u !== null && in_array($u['role'], $roles, true);
}

function require_login(): array {
    $u = current_user();
    if ($u === null) {
        flash('error', 'Please log in to continue.');
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
    return $u;
}

function require_role(string ...$roles): array {
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        render_error('403 – Forbidden', 'Your role does not have access to this page.');
    }
    return $u;
}

function can_edit_post(array $post): bool {
    $u = current_user();
    return $u !== null && ($u['role'] === 'admin'
        || ($u['role'] === 'author' && (int)$post['user_id'] === (int)$u['id']));
}

function can_delete_comment(array $comment): bool {
    $u = current_user();
    return $u !== null && ($u['role'] === 'admin' || (int)$comment['user_id'] === (int)$u['id']);
}

function render_error(string $title, string $msg): never {
    $pageTitle = $title;
    require __DIR__ . '/header.php';
    echo '<div class="card"><h1>' . e($title) . '</h1><p>' . e($msg) . '</p></div>';
    require __DIR__ . '/footer.php';
    exit;
}
