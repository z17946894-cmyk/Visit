<?php

include "../config/koneksi.php";
include "../includes/header.php";

$data = mysqli_query($conn,"
SELECT
umkm_products.*,
umkm_brands.nama_brand
FROM umkm_products
JOIN umkm_brands
ON umkm_products.brand_id =
umkm_brands.id
WHERE umkm_products.status='aktif'
");

?>

<div class="container mt-5">

<h2>
Produk UMKM Batam
</h2>

<div class="row">

<?php
while($p=mysqli_fetch_array($data))
{
?>

<div class="col-md-3 mb-4">

<div class="card h-100">

<img
src="../uploads/products/<?php echo $p['gambar']; ?>"
style="height:220px;object-fit:cover;">

<div class="card-body">

<h5>

<?php echo $p['nama_produk']; ?>

</h5>

<p>

<?php echo $p['nama_brand']; ?>

</p>

<h4>

Rp <?php echo number_format($p['harga']); ?>

</h4>

<a
href="product_detail.php?id=<?php echo $p['id']; ?>"
class="btn btn-success">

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