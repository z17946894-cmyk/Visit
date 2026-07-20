<?php

session_start();

include "../config/koneksi.php";

if(!isset($_SESSION['UserID']))
{
    header("Location: ../loginn.php");
    exit;
}

$user_id = $_SESSION['UserID'];
$item_id = (int)$_GET['id'];

$cek = mysqli_num_rows(
mysqli_query($conn,"
SELECT *
FROM favorites
WHERE user_id='$user_id'
AND module_type='business'
AND item_id='$item_id'
")
);

if($cek==0)
{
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
}

header("Location: detail.php?id=".$item_id);