<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/flash.php';

rx_logout();
rx_flash_set('info', 'You have been logged out.');
header('Location: /login');
exit;
