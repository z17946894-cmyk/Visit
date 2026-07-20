<?php

session_start();

include "../config/koneksi.php";

if(isset($_POST['simpan']))
{
    $nama_bazaar = $_POST['nama_bazaar'];
    $lokasi = $_POST['lokasi'];
    $tanggal_mulai = $_POST['tanggal_mulai'];
    $tanggal_selesai = $_POST['tanggal_selesai'];
    $biaya_tenant = $_POST['biaya_tenant'];
    $deskripsi = $_POST['deskripsi'];

    $poster = "";

    if($_FILES['poster']['name']!="")
    {
        $poster =
        time().'_'.
        $_FILES['poster']['name'];

        move_uploaded_file(
            $_FILES['poster']['tmp_name'],
            "../uploads/bazaar/".$poster
        );
    }

    mysqli_query($conn,"
    INSERT INTO bazaars
    (
        nama_bazaar,
        lokasi,
        tanggal_mulai,
        tanggal_selesai,
        biaya_tenant,
        deskripsi,
        poster
    )
    VALUES
    (
        '$nama_bazaar',
        '$lokasi',
        '$tanggal_mulai',
        '$tanggal_selesai',
        '$biaya_tenant',
        '$deskripsi',
        '$poster'
    )
    ");

    header("Location:bazaar.php");
}

include "../includes/header.php";

?>

<div class="container mt-5">

<h2>
Tambah Bazaar
</h2>

<form method="POST" enctype="multipart/form-data">

<input
type="text"
name="nama_bazaar"
placeholder="Nama Bazaar"
class="form-control mb-3">

<input
type="text"
name="lokasi"
placeholder="Lokasi"
class="form-control mb-3">

<input
type="date"
name="tanggal_mulai"
class="form-control mb-3">

<input
type="date"
name="tanggal_selesai"
class="form-control mb-3">

<input
type="number"
name="biaya_tenant"
placeholder="Biaya Tenant"
class="form-control mb-3">

<textarea
name="deskripsi"
rows="8"
class="form-control mb-3"></textarea>

<input
type="file"
name="poster"
class="form-control mb-3">

<button
type="submit"
name="simpan"
class="btn btn-success">

Simpan Bazaar

</button>

</form>

</div>

<?php
include "../includes/footer.php";
?>