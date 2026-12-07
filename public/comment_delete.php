<?php
require __DIR__ . '/../includes/bootstrap.php';
require_post_csrf();
require_login();

$stmt = db()->prepare('SELECT * FROM comments WHERE id = ?');
$stmt->execute([(int)($_POST['id'] ?? 0)]);
$comment = $stmt->fetch();

if (!$comment || !can_delete_comment($comment)) {
    http_response_code(403);
    render_error('403 – Forbidden', 'You cannot delete that comment.');
}
db()->prepare('DELETE FROM comments WHERE id = ?')->execute([$comment['id']]);
flash('success', 'Comment deleted.');
redirect('post.php?slug=' . urlencode((string)($_POST['slug'] ?? '')) . '#comments');
