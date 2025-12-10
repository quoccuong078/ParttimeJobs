<?php
session_start();
unset($_SESSION['user']);
$_SESSION['success'] = "Đăng xuất thành công!";
header("Location: /parttimejob_v2/public/index.php");
exit;
?>