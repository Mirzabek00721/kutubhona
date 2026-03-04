<?php
session_start();

// Barcha sessiya ma'lumotlarini o'chirish
$_SESSION = array();

// Sessiya cookie'sini o'chirish
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Sessiyani butunlay yo'q qilish
session_destroy();

// Login sahifasiga qaytarish
header("Location: login.php");
exit();
?>