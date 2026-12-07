<?php
// GET q=<text>  ->  {"results":[{title,url,category,author,excerpt,minutes}]}  (powers the Ctrl+K palette)
require __DIR__ . '/../../includes/bootstrap.php';

$q = trim((string)($_GET['q'] ?? ''));
if (mb_strlen($q) < 2) {
    json_out(['results' => []]);
}

$posts = fetch_posts(['q' => mb_substr($q, 0, 60), 'order' => 'views', 'limit' => 6])['posts'];
$out = [];
foreach ($posts as $p) {
    $out[] = [
        'title'    => $p['title'],
        'url'      => url('post.php?slug=' . urlencode($p['slug'])),
        'category' => $p['category'],
        'author'   => $p['username'],
        'excerpt'  => excerpt($p['body'], 90),
        'minutes'  => reading_time($p['body']),
    ];
}
json_out(['results' => $out]);
