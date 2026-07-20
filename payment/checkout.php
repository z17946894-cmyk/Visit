<?php

session_start();

include "../config/koneksi.php";
include "../config/midtrans.php";

$user_id = $_SESSION['id'];

$invoice =
"VISIT-".time();

$gross_amount =
50000;

$params = [

'transaction_details' => [

'order_id' => $invoice,

'gross_amount' => $gross_amount

],

'customer_details' => [

'first_name' => $_SESSION['nama']

]

];

$snapToken =
\Midtrans\Snap::getSnapToken(
$params
);

?>