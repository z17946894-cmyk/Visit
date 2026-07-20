<?php

include "../config/koneksi.php";

$id = $_GET['id'];

mysqli_query($conn,"
UPDATE bazaar_registrations
SET status='approved'
WHERE id='$id'
");

header("Location: tenant.php");