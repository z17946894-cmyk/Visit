<?php

include "../config/koneksi.php";
include "../includes/header.php";

$data = mysqli_query($conn,"
SELECT *
FROM umkm_brands
WHERE status='aktif'
ORDER BY id DESC
");

?>

<div class="container mt-5">

<h2>
Local Brand Batam
</h2>

<div class="row">

<?php
while($brand=mysqli_fetch_array($data))
{
?>

<div class="col-md-4 mb-4">

<div class="card h-100">

<img
src="../uploads/brands/<?php echo $brand['logo']; ?>"
style="height:250px;object-fit:contain;">

<div class="card-body">

<h5>

<?php echo $brand['nama_brand']; ?>

</h5>

<p>

<?php echo $brand['kategori']; ?>

</p>

<a
href="brand_detail.php?id=<?php echo $brand['id']; ?>"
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