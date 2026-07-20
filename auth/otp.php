<?php

session_start();

include "../config/koneksi.php";

$email = $_POST['email'];

$otp = rand(100000,999999);

$expired =
date(
"Y-m-d H:i:s",
strtotime("+10 minutes")
);

mysqli_query($conn,"
UPDATE users
SET
otp_code='$otp',
otp_expired='$expired'
WHERE email='$email'
");