<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/markdown.php';
require_once __DIR__ . '/queries.php';
require_once __DIR__ . '/ui.php';
start_session();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
