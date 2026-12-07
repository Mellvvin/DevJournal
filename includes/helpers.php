<?php
declare(strict_types=1);

/** HTML-escape for output. */
function e(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string {
    return config('base_url') . '/' . ltrim($path, '/');
}

function redirect(string $path): never {
    header('Location: ' . url($path));
    exit;
}

/* ---------- Flash messages (rendered as animated toasts) ---------- */
function flash(string $type, string $msg): void {
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}
function take_flash(): array {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
/** Accepts the token from a form field or from an X-CSRF-Token header (AJAX). */
function csrf_valid(): bool {
    $sent = (string)($_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    return $_SERVER['REQUEST_METHOD'] === 'POST'
        && hash_equals($_SESSION['csrf'] ?? '', $sent);
}
/** Abort the request unless it is a POST carrying a valid CSRF token. */
function require_post_csrf(): void {
    if (!csrf_valid()) {
        http_response_code(400);
        exit('Invalid request (CSRF check failed).');
    }
}

/* ---------- JSON API helpers ---------- */
function json_out(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** For AJAX endpoints: POST + CSRF + login, answering with JSON errors instead of redirects. */
function api_require_user(): array {
    if (!csrf_valid()) {
        json_out(['ok' => false, 'error' => 'Invalid request.'], 400);
    }
    $u = current_user();
    if ($u === null) {
        json_out(['ok' => false, 'error' => 'Please log in first.', 'login' => true], 401);
    }
    return $u;
}

/* ---------- Text helpers ---------- */
function slugify(string $text): string {
    $text = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $text), '-'));
    return $text !== '' ? $text : 'post';
}

/** Unique post slug; appends -2, -3 ... on collision. */
function unique_post_slug(string $title, ?int $ignoreId = null): string {
    $base = slugify($title);
    $slug = $base;
    $n = 2;
    $stmt = db()->prepare('SELECT COUNT(*) FROM posts WHERE slug = ? AND id <> ?');
    while (true) {
        $stmt->execute([$slug, $ignoreId ?? 0]);
        if ((int)$stmt->fetchColumn() === 0) {
            return $slug;
        }
        $slug = $base . '-' . $n++;
    }
}

/** Plain-text teaser from markdown source. */
function excerpt(string $body, int $len = 160): string {
    $plain = preg_replace('/```.*?```/s', ' ', $body);
    $plain = preg_replace('/^\s*#{1,6}\s.*$/m', ' ', (string)$plain);   // drop heading lines
    $plain = preg_replace('/[#>*_`\-\[\]()]+/', ' ', (string)$plain);
    $plain = trim((string)preg_replace('/\s+/', ' ', strip_tags($plain)));
    return mb_strlen($plain) > $len ? rtrim(mb_substr($plain, 0, $len - 1)) . '…' : $plain;
}

function reading_time(string $body): int {
    $words = str_word_count(strip_tags($body));
    return max(1, (int)ceil($words / 200));
}

function fmt_date(?string $ts): string {
    return $ts ? date('M j, Y', strtotime($ts)) : '';
}

function time_ago(?string $ts): string {
    if (!$ts) return '';
    $diff = time() - strtotime($ts);
    if ($diff < 60)       return 'just now';
    if ($diff < 3600)     return (int)($diff / 60) . ' min ago';
    if ($diff < 86400)    return (int)($diff / 3600) . ' h ago';
    if ($diff < 86400 * 7) {
        $d = (int)($diff / 86400);
        return $d . ' day' . ($d === 1 ? '' : 's') . ' ago';
    }
    return fmt_date($ts);
}

function compact_number(int $n): string {
    if ($n >= 1000000) return round($n / 1000000, 1) . 'M';
    if ($n >= 1000)    return round($n / 1000, 1) . 'k';
    return (string)$n;
}

/* ---------- Visual identity (no uploads needed) ---------- */

/** Stable hue 0-359 derived from any string, used for covers and avatars. */
function hue_for(string $seed): int {
    return crc32($seed) % 360;
}

function avatar(string $username, int $size = 32): string {
    $initials = strtoupper(mb_substr($username, 0, 2));
    return '<span class="avatar" style="--h:' . hue_for($username) . ';--s:' . $size . 'px" aria-hidden="true">'
        . e($initials) . '</span>';
}

/** Inline SVG icon (stroke icons, inherit currentColor). */
function icon(string $name, int $size = 18): string {
    static $paths = [
        'heart'    => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>',
        'bookmark' => '<path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>',
        'eye'      => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'clock'    => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'comment'  => '<path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z"/>',
        'search'   => '<circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>',
        'share'    => '<path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M16 6l-4-4-4 4"/><path d="M12 2v13"/>',
        'sun'      => '<circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.2 4.2l1.4 1.4M18.4 18.4l1.4 1.4M1 12h2M21 12h2M4.2 19.8l1.4-1.4M18.4 5.6l1.4-1.4"/>',
        'moon'     => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'edit'     => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'trash'    => '<path d="M3 6h18"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
        'arrow'    => '<path d="M5 12h14"/><path d="M12 5l7 7-7 7"/>',
        'users'    => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'file'     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',
        'chart'    => '<path d="M18 20V10M12 20V4M6 20v-6"/>',
        'flame'    => '<path d="M12 2s5 4.5 5 9.5a5 5 0 0 1-10 0c0-2 1-3.5 2-4.5 0 2 1 3 2 3 0-3 1-5 1-8z"/>',
        'star'     => '<path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/>',
        'copy'     => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'user'     => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'check'    => '<path d="M20 6L9 17l-5-5"/>',
        'x'        => '<path d="M18 6L6 18M6 6l12 12"/>',
    ];
    $p = $paths[$name] ?? '';
    return '<svg class="icon icon-' . e($name) . '" width="' . $size . '" height="' . $size
        . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . $p . '</svg>';
}

/** Escape a search term for use inside LIKE ... ESCAPE '|' (portable across MySQL and SQLite). */
function like_escape(string $s): string {
    return str_replace(['|', '%', '_'], ['||', '|%', '|_'], $s);
}
