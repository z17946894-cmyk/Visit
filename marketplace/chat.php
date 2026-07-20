<?php

session_start();

include "../config/koneksi.php";

if(!isset($_SESSION['id']))
{
    header("Location: ../loginn.php");
    exit;
}

$marketplace_id = (int)$_GET['id'];

$data = mysqli_fetch_array(
mysqli_query($conn,"
SELECT *
FROM marketplace
WHERE id='$marketplace_id'
")
);

$buyer_id = $_SESSION['id'];
$seller_id = $data['user_id'];

$cek = mysqli_query($conn,"
SELECT *
FROM marketplace_chat_rooms
WHERE seller_id='$seller_id'
AND buyer_id='$buyer_id'
AND marketplace_id='$marketplace_id'
");

if(mysqli_num_rows($cek)>0)
{
    $room = mysqli_fetch_array($cek);

    header("Location: room.php?id=".$room['id']);
    exit;
}

mysqli_query($conn,"
INSERT INTO marketplace_chat_rooms
(
seller_id,
buyer_id,
marketplace_id
)
VALUES
(
'$seller_id',
'$buyer_id',
'$marketplace_id'
)
");

$room_id = mysqli_insert_id($conn);

header("Location: room.php?id=".$room_id);