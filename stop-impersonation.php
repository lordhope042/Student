<?php
session_start();
if (isset($_SESSION['impersonate'])) {
    unset($_SESSION['impersonate']);
}
header("Location: admin-dashboard.php");
exit;
?>
