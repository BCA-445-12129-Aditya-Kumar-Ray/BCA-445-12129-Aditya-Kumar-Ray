<?php
session_start();
session_destroy(); // Saare session data ko delete kar dega
header("Location: admin_login.php"); // Wapas login page par bhej dega
exit();
?>