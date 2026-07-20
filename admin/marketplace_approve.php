<?php

session_start();

include "../config/koneksi.php";
include "../includes/log_activity.php";

// Cek apakah user sudah login
if(!isset($_SESSION['id']))
{
    header("Location: ../loginn.php");
    exit;
}

// Cek apakah user memiliki role admin
if($_SESSION['role'] != 'admin')
{
    header("Location: ../index.php");
    exit;
}

// Ambil ID dari parameter URL
$id = $_GET['id'];

// Validasi ID tidak kosong
if(empty($id))
{
    header("Location: marketplace.php");
    exit;
}

// Ambil data postingan sebelum update
$post = mysqli_fetch_array(
    mysqli_query($conn,"
    SELECT *
    FROM marketplace_posts
    WHERE id='$id'
    ")
);

// Update status moderasi menjadi approved
mysqli_query($conn,"
UPDATE marketplace_posts
SET moderation_status='approved'
WHERE id='$id'
");

// ========================================== //
// KIRIM NOTIFIKASI KE USER
// ========================================== //
mysqli_query($conn,"
INSERT INTO notifications
(
user_id,
title,
message,
url
)
VALUES
(
'".$post['user_id']."',
'Iklan Disetujui',
'Iklan marketplace Anda telah disetujui.',
'/visit/profile/profile.php'
)
");

// Log aktivitas
logActivity(
    $conn,
    $_SESSION['id'],
    'Approve Marketplace',
    'Marketplace ID : '.$id
);

// Redirect ke halaman marketplace
header("Location: marketplace.php");
exit;

?>