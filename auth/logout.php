<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(app_url('index.php'));
}

$csrfToken = isset($_POST['csrf_token']) ? (string)$_POST['csrf_token'] : null;
if (!verify_csrf($csrfToken)) {
    set_flash('Permintaan keluar tidak valid. Silakan coba lagi.', 'danger');
    redirect(app_url('index.php'));
}

logout_admin();
redirect(app_url('auth/login.php?logged_out=1'));
