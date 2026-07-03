<?php
session_start();
$isAdmin = isset($_GET['admin']);
$_SESSION = [];
session_destroy();
header('Location: ' . ($isAdmin ? 'admin_login.php' : 'login.php'));
exit;
