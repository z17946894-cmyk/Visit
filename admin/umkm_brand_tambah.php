<?php

session_start();

include "../config/koneksi.php";

if(isset($_POST['simpan']))
{
    $nama_brand = $_POST['nama_brand'];
    $pemilik = $_POST['pemilik'];
    $kategori = $_POST['kategori'];
    $deskripsi = $_POST['deskripsi'];
    $whatsapp = $_POST['whatsapp'];
    $instagram = $_POST['instagram'];
    $website = $_POST['website'];

    $logo = "";

    if($_FILES['logo']['name']!="")
    {
        $logo =
        time().'_'.
        $_FILES['logo']['name'];

        move_uploaded_file(
            $_FILES['logo']['tmp_name'],
            "../uploads/brands/".$logo
        );
    }

    mysqli_query($conn,"
    INSERT INTO umkm_brands
    (
        nama_brand,
        pemilik,
        kategori,
        logo,
        deskripsi,
        whatsapp,
        instagram,
        website
    )
    VALUES
    (
        '$nama_brand',
        '$pemilik',
        '$kategori',
        '$logo',
        '$deskripsi',
        '$whatsapp',
        '$instagram',
        '$website'
    )
    ");

    header("Location: umkm_brand.php");
}

include "../includes/header.php";

?>

<div class="container mt-5">

<h2>
Tambah Brand UMKM
</h2>

<form
method="POST"
enctype="multipart/form-data">

<input
type="text"
name="nama_brand"
placeholder="Nama Brand"
class="form-control mb-3">

<input
type="text"
name="pemilik"
placeholder="Nama Pemilik"
class="form-control mb-3">

<input
type="text"
name="kategori"
placeholder="Kategori"
class="form-control mb-3">

<input
type="text"
name="whatsapp"
placeholder="WhatsApp"
class="form-control mb-3">

<input
type="text"
name="instagram"
placeholder="Instagram"
class="form-control mb-3">

<input
type="text"
name="website"
placeholder="Website"
class="form-control mb-3">

<textarea
name="deskripsi"
rows="6"
class="form-control mb-3"></textarea>

<input
type="file"
name="logo"
class="form-control mb-3">

<button
type="submit"
name="simpan"
class="btn btn-success">

Simpan Brand

</button>

</form>

</div>

<?php
include "../includes/footer.php";
?>