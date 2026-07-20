<?php

session_start();

include "../config/koneksi.php";

$id = $_GET['id'];

mysqli_query($conn,"
DELETE FROM guides
WHERE id='$id'
");

header("Location: guide.php");