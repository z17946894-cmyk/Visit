<?php

session_start();

include "../config/koneksi.php";
include "../includes/header.php";

$id = $_GET['id'];

$data = mysqli_fetch_array(
mysqli_query($conn,"
SELECT *
FROM investment_requests
WHERE id='$id'
")
);

?>

<div class="container mt-5">

<h2>
Detail Pengajuan
</h2>

<hr>

<p>
<b>Nama Usaha :</b>
<?php echo $data['nama_usaha']; ?>
</p>

<p>
<b>Pemilik :</b>
<?php echo $data['nama_pemilik']; ?>
</p>

<p>
<b>WhatsApp :</b>
<?php echo $data['whatsapp']; ?>
</p>

<p>
<b>Email :</b>
<?php echo $data['email']; ?>
</p>

<p>
<b>Lama Usaha :</b>
<?php echo $data['lama_usaha']; ?>
</p>

<p>
<b>Omzet Bulanan :</b>
<?php echo $data['omzet_bulanan']; ?>
</p>

<p>
<b>Kebutuhan Dana :</b>

Rp
<?php echo number_format($data['kebutuhan_dana']); ?>

</p>

<p>
<b>Tujuan Pendanaan :</b>
</p>

<div class="alert alert-light">

<?php echo nl2br($data['tujuan_pendanaan']); ?>

</div>

<p>

<b>Proposal :</b>

<a
href="../uploads/proposal/<?php echo $data['proposal']; ?>"
target="_blank">

Download Proposal

</a>

</p>

<p>

<b>Review Investor :</b>

</p>

<div class="alert alert-warning">

<?php echo nl2br($data['review_notes']); ?>

</div>

</div>

<?php
include "../includes/footer.php";
?>