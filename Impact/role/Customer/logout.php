<?php
session_start();
session_unset();
session_destroy();

// Mengarahkan kembali ke index.php di folder utama (impact/index.php)
header("Location: index.php"); 
exit();
?>