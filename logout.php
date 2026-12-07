<?php
// logout.php - Skrip pintas log keluar dan alihkan ke index.php
require_once __DIR__ . '/security.php';
azzstoreStartSecureSession();
if (isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/db.php';
    logActivityEvent($pdo, 'logout', 'auth', 'Pengguna log keluar melalui pautan terus.');
}
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();
header("Location: index.php");
exit;
?>
