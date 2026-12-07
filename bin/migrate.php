<?php
// Usage: php bin/migrate.php
// Upgrades an existing v1 database to v2 without losing data. Safe to run more than once.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../includes/db.php';

$pdo = db();

/** Run one statement; ignore "already exists" style errors so the script is re-runnable. */
function step(PDO $pdo, string $label, string $sql): void {
    try {
        $pdo->exec($sql);
        echo "  done     $label\n";
    } catch (PDOException $e) {
        $msg = strtolower($e->getMessage());
        if (str_contains($msg, 'duplicate column') || str_contains($msg, 'already exists')) {
            echo "  skipped  $label (already applied)\n";
            return;
        }
        fwrite(STDERR, "  FAILED   $label\n  " . $e->getMessage() . "\n");
        exit(1);
    }
}

echo "Migrating to schema v2...\n";

step($pdo, 'users.bio',       "ALTER TABLE users ADD COLUMN bio VARCHAR(280) NOT NULL DEFAULT ''");
step($pdo, 'posts.views',     "ALTER TABLE posts ADD COLUMN views INT UNSIGNED NOT NULL DEFAULT 0");
step($pdo, 'posts.featured',  "ALTER TABLE posts ADD COLUMN featured TINYINT(1) NOT NULL DEFAULT 0");

step($pdo, 'table tags', "CREATE TABLE IF NOT EXISTS tags (
  id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(40) NOT NULL,
  slug VARCHAR(60) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tags_slug (slug)
) ENGINE=InnoDB");

step($pdo, 'table post_tags', "CREATE TABLE IF NOT EXISTS post_tags (
  post_id INT UNSIGNED NOT NULL,
  tag_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (post_id, tag_id),
  KEY idx_post_tags_tag (tag_id),
  CONSTRAINT fk_pt_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  CONSTRAINT fk_pt_tag  FOREIGN KEY (tag_id)  REFERENCES tags(id)  ON DELETE CASCADE
) ENGINE=InnoDB");

step($pdo, 'table likes', "CREATE TABLE IF NOT EXISTS likes (
  user_id    INT UNSIGNED NOT NULL,
  post_id    INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, post_id),
  KEY idx_likes_post (post_id),
  CONSTRAINT fk_likes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_likes_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB");

step($pdo, 'table bookmarks', "CREATE TABLE IF NOT EXISTS bookmarks (
  user_id    INT UNSIGNED NOT NULL,
  post_id    INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, post_id),
  KEY idx_bookmarks_post (post_id),
  CONSTRAINT fk_bm_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_bm_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB");

echo "Migration complete.\n";
