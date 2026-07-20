<?php

include "../config/koneksi.php";
include "../includes/header.php";

$query = mysqli_query($conn,"
SELECT *
FROM lost_found
WHERE status='approved'
ORDER BY id DESC
");

?>

<div class="container mt-5">

<h2>
Lost & Found Batam
</h2>

<p>
Temukan barang hilang atau bantu menemukan pemilik barang.
</p>

<?php
if(isset($_SESSION['id']))
{
?>

<a
href="lost_found_tambah.php"
class="btn btn-success mb-4">

+ Buat Laporan

</a>

<?php
}
?>

<div class="row">

<?php

while($data=mysqli_fetch_array($query))
{
?>

<div class="col-md-4 mb-4">

<div class="card h-100">

<img
src="../uploads/lostfound/<?php echo $data['gambar']; ?>"
style="height:250px;object-fit:cover;">

<div class="card-body">

<span class="badge bg-<?php echo $data['jenis']=='lost' ? 'danger' : 'success'; ?>">

<?php echo strtoupper($data['jenis']); ?>

</span>

<h5 class="mt-2">

<?php echo $data['judul']; ?>

</h5>

<p>

Lokasi:
<?php echo $data['lokasi']; ?>

</p>

<a
href="lost_found_detail.php?id=<?php echo $data['id']; ?>"
class="btn btn-primary">

Detail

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