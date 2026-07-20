<?php

session_start();

include "../config/koneksi.php";

$id = $_GET['id'];

mysqli_query($conn,"
DELETE FROM marketplace_posts
WHERE id='$id'
AND user_id='".$_SESSION['id']."'
");

header("Location: ../profile/profile.php");