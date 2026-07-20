<?php

include "config/koneksi.php";
include "includes/header.php";

if(isset($_POST['submit']))
{
    $usaha=$_POST['usaha'];
    $pemilik=$_POST['pemilik'];
    $whatsapp=$_POST['whatsapp'];
    $email=$_POST['email'];
    $lama=$_POST['lama'];
    $omzet=$_POST['omzet'];
    $dana=$_POST['dana'];
    $tujuan=$_POST['tujuan'];

    mysqli_query($conn,"
    INSERT INTO investment_requests
    (
        nama_usaha,
        nama_pemilik,
        whatsapp,
        email,
        lama_usaha,
        omzet_bulanan,
        kebutuhan_dana,
        tujuan_pendanaan
    )
    VALUES
    (
        '$usaha',
        '$pemilik',
        '$whatsapp',
        '$email',
        '$lama',
        '$omzet',
        '$dana',
        '$tujuan'
    )
    ");

    echo "
    <div class='alert alert-success'>
    Pengajuan berhasil dikirim.
    </div>
    ";
}
?>

<div class="container mt-5">

<h2>

UMKM Investment Funding

</h2>

<p>

Program pendanaan untuk pelaku UMKM Kota Batam.

</p>

<form method="POST">

<input
type="text"
name="usaha"
class="form-control mb-3"
placeholder="Nama Usaha"
required>

<input
type="text"
name="pemilik"
class="form-control mb-3"
placeholder="Nama Pemilik"
required>

<input
type="text"
name="whatsapp"
class="form-control mb-3"
placeholder="WhatsApp"
required>

<input
type="email"
name="email"
class="form-control mb-3"
placeholder="Email"
required>

<input
type="text"
name="lama"
class="form-control mb-3"
placeholder="Lama Usaha">

<input
type="text"
name="omzet"
class="form-control mb-3"
placeholder="Omzet Bulanan">

<input
type="number"
name="dana"
class="form-control mb-3"
placeholder="Kebutuhan Dana">

<textarea
name="tujuan"
class="form-control mb-3"
rows="5"
placeholder="Tujuan Pendanaan"></textarea>

<button
type="submit"
name="submit"
class="btn btn-primary">

Ajukan Pendanaan

</button>

</form>

</div>

<?php
include "includes/footer.php";
?>