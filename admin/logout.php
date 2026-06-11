<?php
require_once __DIR__ . '/../config.php';

// Clear admin credentials
unset($_SESSION['admin_logged_in']);
set_flash_message('success', 'Anda telah berhasil keluar dari sistem.');

header("Location: login.php");
exit;
?>
