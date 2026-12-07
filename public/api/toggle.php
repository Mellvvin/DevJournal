<?php
// POST post_id=<int>&kind=like|bookmark  ->  {"ok":true,"active":bool,"count":int}
require __DIR__ . '/../../includes/bootstrap.php';
$user = api_require_user();

$kind = (string)($_POST['kind'] ?? '');
$table = ['like' => 'likes', 'bookmark' => 'bookmarks'][$kind] ?? null;
if ($table === null) {
    json_out(['ok' => false, 'error' => 'Unknown action.'], 400);
}

$postId = (int)($_POST['post_id'] ?? 0);
$stmt = db()->prepare("SELECT id FROM posts WHERE id = ? AND status = 'published'");
$stmt->execute([$postId]);
if (!$stmt->fetchColumn()) {
    json_out(['ok' => false, 'error' => 'Post not found.'], 404);
}

// $table comes from the fixed map above, never from user input.
$exists = db()->prepare("SELECT COUNT(*) FROM $table WHERE user_id = ? AND post_id = ?");
$exists->execute([$user['id'], $postId]);

if ((int)$exists->fetchColumn() > 0) {
    db()->prepare("DELETE FROM $table WHERE user_id = ? AND post_id = ?")->execute([$user['id'], $postId]);
    $active = false;
} else {
    try {
        db()->prepare("INSERT INTO $table (user_id, post_id) VALUES (?, ?)")->execute([$user['id'], $postId]);
    } catch (PDOException $e) {
        // A double-click can race past the check above; the primary key makes that harmless.
    }
    $active = true;
}

$count = db()->prepare("SELECT COUNT(*) FROM $table WHERE post_id = ?");
$count->execute([$postId]);
json_out(['ok' => true, 'active' => $active, 'count' => (int)$count->fetchColumn()]);
