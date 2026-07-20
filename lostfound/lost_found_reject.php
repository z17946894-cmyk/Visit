<?php

include "../config/koneksi.php";

$id=$_GET['id'];

mysqli_query($conn,"
UPDATE lost_found
SET status='rejected'
WHERE id='$id'
");

header("Location:lost_found.php");