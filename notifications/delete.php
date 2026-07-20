<?php

session_start();

include "../config/koneksi.php";

$id = (int)$_GET['id'];

mysqli_query($conn,"
DELETE FROM notifications
WHERE id='$id'
");

header("Location: index.php");