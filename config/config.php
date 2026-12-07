<?php
// Configuration. Override any value with an environment variable.
return [
    'db' => [
        'dsn'  => getenv('BLOG_DB_DSN')  ?: 'mysql:host=127.0.0.1;port=3306;dbname=blog_system;charset=utf8mb4',
        'user' => getenv('BLOG_DB_USER') ?: 'root',
        'pass' => getenv('BLOG_DB_PASS') ?: '',
    ],
    // '' when the web root is /public (php -S localhost:8000 -t public).
    // Under XAMPP/WAMP use e.g. '/blog-system/public'.
    'base_url'  => rtrim(getenv('BLOG_BASE_URL') ?: '', '/'),
    'site_name' => 'DevJournal',
    'per_page'  => 6,
];
