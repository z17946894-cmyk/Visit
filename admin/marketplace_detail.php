<?php

include "../config/koneksi.php";

$id = $_GET['id'];

$data = mysqli_fetch_array(
mysqli_query($conn,"
SELECT *
FROM marketplace
WHERE id='$id'
")
);

include "../includes/header.php";

?>

<div class="container mt-5">

<h2>

<?php echo $data['judul']; ?>

</h2>

<img
src="../uploads/marketplace/<?php echo $data['gambar']; ?>"
class="img-fluid mb-3">

<p>

<?php echo nl2br($data['deskripsi']); ?>

</p>

<h4>

Rp <?php echo number_format($data['harga']); ?>

</h4>

<a
href="marketplace_approve.php?id=<?php echo $data['id']; ?>"
class="btn btn-success">

Approve

</a>

<a
href="marketplace_reject.php?id=<?php echo $data['id']; ?>"
class="btn btn-danger">

Reject

</a>

</div>