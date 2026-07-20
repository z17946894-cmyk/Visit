<?php

include "../config/koneksi.php";
include "../includes/header.php";

$id = $_GET['id'];

$data = mysqli_fetch_array(
mysqli_query($conn,"
SELECT *
FROM umkm_products
WHERE id='$id'
")
);

?>

<div class="container mt-5">

<div class="row">

<div class="col-md-5">

<img
src="../uploads/products/<?php echo $data['gambar']; ?>"
class="img-fluid">

</div>

<div class="col-md-7">

<h2>

<?php echo $data['nama_produk']; ?>

</h2>

<h3>

Rp <?php echo number_format($data['harga']); ?>

</h3>

<p>

<?php echo $data['deskripsi']; ?>

</p>

<p>

Stok :
<?php echo $data['stok']; ?>

</p>

</div>

</div>

</div>

<?php
include "../includes/footer.php";
?>