<?php

include "../config/koneksi.php";

$json =
file_get_contents(
'php://input'
);

$data =
json_decode(
$json,
true
);

$order_id =
$data['order_id'];

$status =
$data['transaction_status'];

if(
$status=="settlement"
)
{
    mysqli_query($conn,"
    UPDATE payments
    SET status='paid'
    WHERE invoice='$order_id'
    ");
}