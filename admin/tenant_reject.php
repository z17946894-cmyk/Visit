<?php

include "../config/koneksi.php";

$id = $_GET['id'];

mysqli_query($conn,"
UPDATE bazaar_registrations
SET status='rejected'
WHERE id='$id'
");

header("Location: tenant.php");