<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$_SESSION = [];
session_destroy();

session_start();
set_flash('info', 'You have been signed out.');
header('Location: /index.php');
exit;
