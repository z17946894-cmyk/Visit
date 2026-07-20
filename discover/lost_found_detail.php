<?php

include "../config/koneksi.php";
include "../includes/header.php";

$id = $_GET['id'];

$query = mysqli_query($conn,"
SELECT *
FROM lost_found
WHERE id='$id'
");

$data = mysqli_fetch_array($query);

?>

<div class="container mt-5">

<div class="row">

<div class="col-md-6">

<img
src="../uploads/lostfound/<?php echo $data['gambar']; ?>"
class="img-fluid rounded">

</div>

<div class="col-md-6">

<span class="badge bg-<?php echo $data['jenis']=='lost' ? 'danger' : 'success'; ?>">

<?php echo strtoupper($data['jenis']); ?>

</span>

<h2 class="mt-3">

<?php echo $data['judul']; ?>

</h2>

<hr>

<p>

<b>Lokasi :</b>

<?php echo $data['lokasi']; ?>

</p>

<p>

<b>Tanggal :</b>

<?php echo $data['tanggal']; ?>

</p>

<p>

<b>Kontak :</b>

<?php echo $data['kontak']; ?>

</p>

<p>

<?php echo nl2br($data['deskripsi']); ?>

</p>

<a
href="https://wa.me/<?php echo $data['kontak']; ?>"
target="_blank"
class="btn btn-success">

Hubungi

</a>

</div>

</div>

</div>

<?php
include "../includes/footer.php";
?>