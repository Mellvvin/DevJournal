<?php
declare(strict_types=1);

/**
 * All the read queries behind the pages. Everything is parameterised, and the SQL sticks to
 * constructs that behave the same on MySQL and SQLite (the test suite runs on SQLite).
 */

/**
 * Fetch posts with author, category, like/comment counts and the current user's flags.
 *
 * Options: q, category (slug), tag (slug), author_id, status ('published'|'draft'|'any'),
 *          bookmarked_by (user id), exclude_id, featured (bool), category_id,
 *          order ('new'|'views'|'likes'), limit, offset
 *
 * @return array{posts: array, total: int}
 */
function fetch_posts(array $o = []): array {
    $uid = current_user()['id'] ?? null;
    $where = [];
    $params = [];

    $status = $o['status'] ?? 'published';
    if ($status !== 'any') {
        $where[] = 'p.status = :status';
        $params[':status'] = $status;
    }
    if (!empty($o['q'])) {
        $like = '%' . like_escape((string)$o['q']) . '%';
        $where[] = "(p.title LIKE :q1 ESCAPE '|' OR p.body LIKE :q2 ESCAPE '|')";
        $params[':q1'] = $like;
        $params[':q2'] = $like;
    }
    if (!empty($o['category'])) {
        $where[] = 'c.slug = :cat';
        $params[':cat'] = $o['category'];
    }
    if (!empty($o['category_id'])) {
        $where[] = 'p.category_id = :catid';
        $params[':catid'] = (int)$o['category_id'];
    }
    if (!empty($o['tag'])) {
        $where[] = 'EXISTS (SELECT 1 FROM post_tags pt JOIN tags t ON t.id = pt.tag_id
                             WHERE pt.post_id = p.id AND t.slug = :tag)';
        $params[':tag'] = $o['tag'];
    }
    if (!empty($o['author_id'])) {
        $where[] = 'p.user_id = :author';
        $params[':author'] = (int)$o['author_id'];
    }
    if (!empty($o['bookmarked_by'])) {
        $where[] = 'EXISTS (SELECT 1 FROM bookmarks bm WHERE bm.post_id = p.id AND bm.user_id = :bmby)';
        $params[':bmby'] = (int)$o['bookmarked_by'];
    }
    if (!empty($o['exclude_id'])) {
        $where[] = 'p.id <> :excl';
        $params[':excl'] = (int)$o['exclude_id'];
    }
    if (!empty($o['featured'])) {
        $where[] = 'p.featured = 1';
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $joins = 'FROM posts p
              JOIN users u ON u.id = p.user_id
         LEFT JOIN categories c ON c.id = p.category_id';

    $count = db()->prepare("SELECT COUNT(*) $joins $whereSql");
    $count->execute($params);
    $total = (int)$count->fetchColumn();

    $order = match ($o['order'] ?? 'new') {
        'views' => 'p.views DESC, p.id DESC',
        'likes' => 'like_count DESC, p.id DESC',
        default => 'COALESCE(p.published_at, p.created_at) DESC, p.id DESC',
    };

    $flags = $uid
        ? '(SELECT COUNT(*) FROM likes lk WHERE lk.post_id = p.id AND lk.user_id = :uid_l) AS liked,
           (SELECT COUNT(*) FROM bookmarks bk WHERE bk.post_id = p.id AND bk.user_id = :uid_b) AS bookmarked'
        : '0 AS liked, 0 AS bookmarked';
    if ($uid) {
        $params[':uid_l'] = $uid;
        $params[':uid_b'] = $uid;
    }

    $sql = "SELECT p.id, p.user_id, p.title, p.slug, p.body, p.status, p.views, p.featured,
                   p.created_at, p.published_at, u.username, c.name AS category, c.slug AS category_slug,
                   (SELECT COUNT(*) FROM likes l WHERE l.post_id = p.id) AS like_count,
                   (SELECT COUNT(*) FROM comments cm WHERE cm.post_id = p.id) AS comment_count,
                   $flags
            $joins $whereSql
            ORDER BY $order
            LIMIT :limit OFFSET :offset";
    $stmt = db()->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', (int)($o['limit'] ?? 10), PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int)($o['offset'] ?? 0), PDO::PARAM_INT);
    $stmt->execute();

    return ['posts' => attach_tags($stmt->fetchAll()), 'total' => $total];
}

/** Adds a 'tags' list (name + slug) to each post, using one extra query for the whole page. */
function attach_tags(array $posts): array {
    if (!$posts) return $posts;
    $ids = array_map(fn($p) => (int)$p['id'], $posts);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare(
        "SELECT pt.post_id, t.name, t.slug FROM post_tags pt JOIN tags t ON t.id = pt.tag_id
          WHERE pt.post_id IN ($in) ORDER BY t.name");
    $stmt->execute($ids);
    $map = [];
    foreach ($stmt->fetchAll() as $r) {
        $map[(int)$r['post_id']][] = ['name' => $r['name'], 'slug' => $r['slug']];
    }
    foreach ($posts as &$p) {
        $p['tags'] = $map[(int)$p['id']] ?? [];
    }
    return $posts;
}

function popular_tags(int $limit = 12): array {
    $stmt = db()->prepare(
        "SELECT t.name, t.slug, COUNT(*) AS n
           FROM tags t
           JOIN post_tags pt ON pt.tag_id = t.id
           JOIN posts p ON p.id = pt.post_id AND p.status = 'published'
          GROUP BY t.id, t.name, t.slug
          ORDER BY n DESC, t.name
          LIMIT :limit");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/** Replace a post's tags from a comma-separated string (max 5 tags, 30 chars each). */
function sync_tags(int $postId, string $csv): void {
    $names = [];
    foreach (explode(',', $csv) as $raw) {
        $name = trim(preg_replace('/\s+/', ' ', $raw));
        if ($name === '') continue;
        $name = mb_substr($name, 0, 30);
        $names[slugify($name)] = $name;       // de-duplicates by slug
        if (count($names) >= 5) break;
    }
    $pdo = db();
    $pdo->prepare('DELETE FROM post_tags WHERE post_id = ?')->execute([$postId]);
    foreach ($names as $slug => $name) {
        $find = $pdo->prepare('SELECT id FROM tags WHERE slug = ?');
        $find->execute([$slug]);
        $tagId = $find->fetchColumn();
        if (!$tagId) {
            $pdo->prepare('INSERT INTO tags (name, slug) VALUES (?, ?)')->execute([$name, $slug]);
            $tagId = $pdo->lastInsertId();
        }
        $pdo->prepare('INSERT INTO post_tags (post_id, tag_id) VALUES (?, ?)')->execute([$postId, $tagId]);
    }
}

function post_tag_names(int $postId): string {
    $stmt = db()->prepare('SELECT t.name FROM post_tags pt JOIN tags t ON t.id = pt.tag_id
                            WHERE pt.post_id = ? ORDER BY t.name');
    $stmt->execute([$postId]);
    return implode(', ', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/** Related posts: same category first, topped up with the most-viewed others. */
function related_posts(array $post, int $n = 3): array {
    $found = [];
    if (!empty($post['category_id'])) {
        $found = fetch_posts(['category_id' => $post['category_id'], 'exclude_id' => $post['id'],
                              'order' => 'views', 'limit' => $n])['posts'];
    }
    if (count($found) < $n) {
        $have = array_map(fn($p) => (int)$p['id'], $found);
        $more = fetch_posts(['exclude_id' => $post['id'], 'order' => 'views', 'limit' => $n + count($have)])['posts'];
        foreach ($more as $p) {
            if (count($found) >= $n) break;
            if (!in_array((int)$p['id'], $have, true)) $found[] = $p;
        }
    }
    return $found;
}

/** Counts shown on the public home page hero. */
function site_counts(): array {
    $pdo = db();
    return [
        'posts'   => (int)$pdo->query("SELECT COUNT(*) FROM posts WHERE status = 'published'")->fetchColumn(),
        'authors' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('admin','author')")->fetchColumn(),
        'readers' => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    ];
}

/**
 * Dashboard numbers. Admins see the whole site, authors only their own posts.
 * @return array{posts:int, drafts:int, views:int, likes:int, comments:int, top: array}
 */
function dashboard_stats(array $user): array {
    $pdo = db();
    $scope = $user['role'] === 'admin' ? '' : ' AND p.user_id = ' . (int)$user['id'];

    $row = $pdo->query(
        "SELECT SUM(CASE WHEN p.status = 'published' THEN 1 ELSE 0 END) AS posts,
                SUM(CASE WHEN p.status = 'draft' THEN 1 ELSE 0 END) AS drafts,
                COALESCE(SUM(p.views), 0) AS views
           FROM posts p WHERE 1 = 1 $scope")->fetch();

    $likes = (int)$pdo->query(
        "SELECT COUNT(*) FROM likes l JOIN posts p ON p.id = l.post_id WHERE 1 = 1 $scope")->fetchColumn();
    $comments = (int)$pdo->query(
        "SELECT COUNT(*) FROM comments c JOIN posts p ON p.id = c.post_id WHERE 1 = 1 $scope")->fetchColumn();

    $top = $pdo->query(
        "SELECT p.title, p.slug, p.views,
                (SELECT COUNT(*) FROM likes l WHERE l.post_id = p.id) AS likes
           FROM posts p WHERE p.status = 'published' $scope
          ORDER BY p.views DESC, p.id DESC LIMIT 6")->fetchAll();

    return [
        'posts'    => (int)($row['posts'] ?? 0),
        'drafts'   => (int)($row['drafts'] ?? 0),
        'views'    => (int)($row['views'] ?? 0),
        'likes'    => $likes,
        'comments' => $comments,
        'top'      => $top,
    ];
}

/** Public stats for an author profile. */
function author_stats(int $userId): array {
    $pdo = db();
    $s = $pdo->prepare("SELECT COUNT(*) AS posts, COALESCE(SUM(views), 0) AS views
                          FROM posts WHERE user_id = ? AND status = 'published'");
    $s->execute([$userId]);
    $row = $s->fetch();
    $l = $pdo->prepare("SELECT COUNT(*) FROM likes l JOIN posts p ON p.id = l.post_id
                         WHERE p.user_id = ? AND p.status = 'published'");
    $l->execute([$userId]);
    return ['posts' => (int)$row['posts'], 'views' => (int)$row['views'], 'likes' => (int)$l->fetchColumn()];
}
