<?php

include "../config/koneksi.php";

$email = $_POST['email'];

$otp = $_POST['otp'];

$user = mysqli_fetch_array(
mysqli_query($conn,"
SELECT *
FROM users
WHERE email='$email'
AND otp_code='$otp'
")
);

if($user)
{
    mysqli_query($conn,"
    UPDATE users
    SET email_verified='1'
    WHERE id='".$user['id']."'
    ");

    echo "Verifikasi berhasil";
}
else
{
    echo "OTP salah";
}