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

// Hapus data boost yang pending
mysqli_query($conn, "
    DELETE FROM marketplace_boosts 
    WHERE order_id = '$order_id' AND user_id = '{$_SESSION['id']}' AND status = 'pending'
");

// Redirect ke my_boosts dengan status error
header("Location: my_boosts.php?status=error");
exit;
?>  