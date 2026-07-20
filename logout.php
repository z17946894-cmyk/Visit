<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 1. Kosongkan semua variable session
$_SESSION = [];

// 2. Hapus cookie session di browser (ini yang hilang di kode lama)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// 3. Baru hancurkan data session di server
session_destroy();

header("Location: loginn.php");
exit;