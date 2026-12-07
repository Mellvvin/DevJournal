<?php
require __DIR__ . '/../includes/bootstrap.php';
require_post_csrf();
require_role('admin', 'author');

$stmt = db()->prepare('SELECT * FROM posts WHERE id = ?');
$stmt->execute([(int)($_POST['id'] ?? 0)]);
$post = $stmt->fetch();

if (!$post || !can_edit_post($post)) {
    http_response_code(403);
    render_error('403 – Forbidden', 'You cannot delete that post.');
}
db()->prepare('DELETE FROM posts WHERE id = ?')->execute([$post['id']]);
flash('success', 'Post deleted.');
redirect('dashboard.php');
