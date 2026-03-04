<?php
// Ma'lumotlar bazasiga ulanish sozlamalari
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'kutubxona_db');

// Ma'lumotlar bazasiga ulanish
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Ulanishni tekshirish
if (!$conn) {
    die("Ulanishda xatolik: " . mysqli_connect_error());
}

// UTF-8 kodlashni o'rnatish
mysqli_set_charset($conn, "utf8");

// Sessiyani boshlash
session_start();

// Foydalanuvchi kirganligini tekshirish funksiyasi
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Foydalanuvchi adminligini tekshirish
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin';
}

// Redirect funksiyasi
function redirect($url) {
    header("Location: $url");
    exit();
}

// Xatolik xabarlarini saqlash
function setError($message) {
    $_SESSION['error'] = $message;
}

// Muvaffaqiyat xabarlarini saqlash
function setSuccess($message) {
    $_SESSION['success'] = $message;
}

// Xabarlarni ko'rsatish
function displayMessages() {
    if (isset($_SESSION['error'])) {
        echo '<div class="alert alert-error">' . $_SESSION['error'] . '</div>';
        unset($_SESSION['error']);
    }
    if (isset($_SESSION['success'])) {
        echo '<div class="alert alert-success">' . $_SESSION['success'] . '</div>';
        unset($_SESSION['success']);
    }
}
?>