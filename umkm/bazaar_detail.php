<?php

include "../config/koneksi.php";
include "../includes/header.php";

$id = $_GET['id'];

$query = mysqli_query($conn,"
SELECT *
FROM bazaars
WHERE id='$id'
");

$data = mysqli_fetch_array($query);

?>

<div class="container mt-5">

<div class="row">

<div class="col-md-5">

<img
src="../uploads/bazaar/<?php echo $data['poster']; ?>"
class="img-fluid rounded">

</div>

<div class="col-md-7">

<h2>

<?php echo $data['nama_bazaar']; ?>

</h2>

<hr>

<p>

📍 Lokasi :
<?php echo $data['lokasi']; ?>

</p>

<p>

📅 Tanggal :
<?php echo $data['tanggal_mulai']; ?>
-
<?php echo $data['tanggal_selesai']; ?>

</p>

<p>

💰 Biaya Tenant :
Rp <?php echo number_format($data['biaya_tenant']); ?>

</p>

<p>

<?php echo nl2br($data['deskripsi']); ?>

</p>

<a
href="registrasi_bazaar.php?id=<?php echo $data['id']; ?>"
class="btn btn-success">

Daftar Sebagai Tenant

</a>

</div>

</div>

</div>

<?php
include "../includes/footer.php";
?>