
<?php
session_start();

// Hapus semua session admin
$_SESSION = [];

// Hapus session
session_destroy();

// Arahkan langsung ke login pengguna
header("Location: login.php");
exit;
?>
