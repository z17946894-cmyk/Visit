<?php

include "../config/koneksi.php";
include "../includes/header.php";

$id = $_GET['id'];

$brand = mysqli_fetch_array(
mysqli_query($conn,"
SELECT *
FROM umkm_brands
WHERE id='$id'
")
);

?>

<div class="container mt-5">

<div class="row">

<div class="col-md-4">

<img
src="../uploads/brands/<?php echo $brand['logo']; ?>"
class="img-fluid">

</div>

<div class="col-md-8">

<h2>

<?php echo $brand['nama_brand']; ?>

</h2>

<p>

<?php echo $brand['deskripsi']; ?>

</p>

<p>

<b>Kategori :</b>
<?php echo $brand['kategori']; ?>

</p>

<p>

<b>WhatsApp :</b>
<?php echo $brand['whatsapp']; ?>

</p>

<p>

<b>Instagram :</b>
<?php echo $brand['instagram']; ?>

</p>

</div>

</div>

<hr>

<h3>Produk</h3>

<div class="row">

<?php

$produk = mysqli_query($conn,"
SELECT *
FROM umkm_products
WHERE brand_id='$id'
");

while($item=mysqli_fetch_array($produk))
{
?>

<div class="col-md-3 mb-4">

<div class="card">

<img
src="../uploads/products/<?php echo $item['gambar']; ?>"
height="180"
style="object-fit:cover;">

<div class="card-body">

<h5>

<?php echo $item['nama_produk']; ?>

</h5>

<p>

Rp <?php echo number_format($item['harga']); ?>

</p>

<a
href="product_detail.php?id=<?php echo $item['id']; ?>"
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