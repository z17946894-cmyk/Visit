<?php

include "../config/koneksi.php";
include "../includes/header.php";

$data = mysqli_query($conn,"
SELECT *
FROM bazaars
WHERE status='aktif'
ORDER BY tanggal_mulai ASC
");

?>

<div class="container mt-5">

<h2>
Upcoming Bazaar UMKM
</h2>

<div class="row">

<?php
while($b=mysqli_fetch_array($data))
{
?>

<div class="col-md-4 mb-4">

<div class="card h-100">

<img
src="../uploads/bazaar/<?php echo $b['poster']; ?>"
style="height:300px;object-fit:cover;">

<div class="card-body">

<h5>

<?php echo $b['nama_bazaar']; ?>

</h5>

<p>

📍 <?php echo $b['lokasi']; ?>

</p>

<p>

📅
<?php echo date('d M Y',strtotime($b['tanggal_mulai'])); ?>

-

<?php echo date('d M Y',strtotime($b['tanggal_selesai'])); ?>

</p>

<a
href="bazaar_detail.php?id=<?php echo $b['id']; ?>"
class="btn btn-warning">

Lihat Detail

</a>

</div>

</div>

</div>

<?php
}
?>

</div>

</div>

<?php
include "../includes/footer.php";
?>