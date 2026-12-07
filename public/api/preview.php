<?php
// POST body=<markdown>  ->  {"ok":true,"html":"..."}  (live preview in the editor)
// Uses the exact same server-side renderer as published posts, so what you preview is what you get.
require __DIR__ . '/../../includes/bootstrap.php';
$user = api_require_user();
if (!in_array($user['role'], ['admin', 'author'], true)) {
    json_out(['ok' => false, 'error' => 'Forbidden.'], 403);
}
$body = mb_substr((string)($_POST['body'] ?? ''), 0, 100000);
json_out(['ok' => true, 'html' => render_markdown($body)['html'], 'minutes' => reading_time($body)]);
