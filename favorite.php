<?php

session_start();

include "../config/koneksi.php";

$item_id=$_GET['id'];

$user_id=$_SESSION['UserID'];

mysqli_query($conn,"
INSERT INTO favorites
(
user_id,
module_type,
item_id
)
VALUES
(
'$user_id',
'business',
'$item_id'
)
");

header("Location: detail.php?id=".$item_id);