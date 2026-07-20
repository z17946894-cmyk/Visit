<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['id'])) {
    header("Location: ../loginn.php");
    exit;
}

$order_id = $_GET['order_id'] ?? '';

if (empty($order_id)) {
    header("Location: premium.php");
    exit;
}

// Redirect ke my_boosts dengan status pending
header("Location: my_boosts.php?status=pending");
exit;
?>