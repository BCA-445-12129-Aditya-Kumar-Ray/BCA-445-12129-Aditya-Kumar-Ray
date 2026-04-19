<?php
session_start();

// 1. Saare session variables ko khali karo
$_SESSION = array();

// 2. Agar session cookie use ho rahi hai toh usse expire karo
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-42000, '/');
}

// 3. Session ko poori tarah destroy karo
session_destroy();

// 4. Wapas Login page par redirect karo
header("Location: login.php");
exit();
?>