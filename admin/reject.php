<?php

session_start();

include "../config/koneksi.php";

if($_SESSION['role'] != 'admin')
{
    exit;
}

$id = $_GET['id'];

mysqli_query($conn,"
UPDATE marketplace_posts
SET status='rejected'
WHERE id='$id'
");

header("Location: marketplace.php");