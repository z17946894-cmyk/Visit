<?php

include "../config/koneksi.php";

$id = $_GET['id'];

mysqli_query($conn,"
UPDATE investment_requests
SET status='rejected'
WHERE id='$id'
");

header("Location: investment.php");