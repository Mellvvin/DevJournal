<?php
require __DIR__ . '/../includes/bootstrap.php';
require_post_csrf();
logout_user();
start_session();
flash('success', 'You have been logged out.');
redirect('index.php');
