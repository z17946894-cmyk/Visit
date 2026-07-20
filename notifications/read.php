<?php

session_start();

include "../config/koneksi.php";

$id = (int)$_GET['id'];

$data = mysqli_fetch_array(
mysqli_query($conn,"
SELECT *
FROM notifications
WHERE id='$id'
")
);

mysqli_query($conn,"
UPDATE notifications
SET is_read='1'
WHERE id='$id'
");

header("Location: ".$data['url']);