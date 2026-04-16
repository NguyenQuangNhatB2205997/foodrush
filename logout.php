<?php
// logout.php — Hủy session và chuyển về trang chủ
session_start();
$_SESSION = [];
session_destroy();
header("Location: index.php");
exit;
?>
