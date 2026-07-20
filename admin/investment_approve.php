<?php

session_start();

include "../config/koneksi.php";

$id = (int)$_GET['id'];

/* Ambil data iklan */
$post = mysqli_fetch_array(
mysqli_query($conn,"
SELECT *
FROM marketplace_posts
WHERE id='$id'
")
);

/* Approve */
mysqli_query($conn,"
UPDATE marketplace_posts
SET status='approved'
WHERE id='$id'
");

/* Ambil data user pemilik iklan */
$data_user = mysqli_fetch_array(
mysqli_query($conn,"
SELECT *
FROM users
WHERE id='".$post['user_id']."'
")
);

/* Simpan notifikasi website */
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
'Iklan marketplace Anda telah disetujui admin.',
'/visit/profile/profile.php'
)
");

/* Kirim Email */
$email = $data_user['email'];

$subject = "Iklan Disetujui";

$message = "
Halo ".$data_user['nama_lengkap']."<br><br>

Iklan marketplace Anda dengan judul:

<b>".$post['judul']."</b>

<br><br>

telah disetujui oleh admin VISIT.
";

/* panggil email */
include "../email/send.php";

header("Location: marketplace.php");
exit;
?>