<?php
// auth/logout.php
require_once __DIR__ . '/../includes/functions.php';

// Hapus semua data sesi
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

session_start();
$_SESSION['flash_sukses'] = 'Anda telah berhasil keluar dari sistem.';
header("Location: " . base_url('auth/login.php'));
exit;
