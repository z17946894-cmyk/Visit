<?php

include "../config/koneksi.php";
include "../includes/header.php";

$id_bazaar = $_GET['id'];

if(isset($_POST['daftar']))
{
    $nama_usaha = mysqli_real_escape_string(
        $conn,
        $_POST['nama_usaha']
    );

    $nama_pemilik = mysqli_real_escape_string(
        $conn,
        $_POST['nama_pemilik']
    );

    $whatsapp = mysqli_real_escape_string(
        $conn,
        $_POST['whatsapp']
    );

    $email = mysqli_real_escape_string(
        $conn,
        $_POST['email']
    );

    $kategori = mysqli_real_escape_string(
        $conn,
        $_POST['kategori']
    );

    $produk = mysqli_real_escape_string(
        $conn,
        $_POST['produk']
    );

    mysqli_query($conn,"
    INSERT INTO bazaar_registrations
    (
        bazaar_id,
        nama_usaha,
        nama_pemilik,
        whatsapp,
        email,
        kategori,
        produk
    )
    VALUES
    (
        '$id_bazaar',
        '$nama_usaha',
        '$nama_pemilik',
        '$whatsapp',
        '$email',
        '$kategori',
        '$produk'
    )
    ");

    echo "
    <script>
    alert('Pendaftaran berhasil dikirim');
    window.location='bazaar.php';
    </script>
    ";
}

?>

<div class="container mt-5">

<h2>
Registrasi Tenant Bazaar
</h2>

<form method="POST">

<div class="mb-3">

<label>Nama Usaha</label>

<input
type="text"
name="nama_usaha"
class="form-control"
required>

</div>

<div class="mb-3">

<label>Nama Pemilik</label>

<input
type="text"
name="nama_pemilik"
class="form-control"
required>

</div>

<div class="mb-3">

<label>WhatsApp</label>

<input
type="text"
name="whatsapp"
class="form-control"
required>

</div>

<div class="mb-3">

<label>Email</label>

<input
type="email"
name="email"
class="form-control">

</div>

<div class="mb-3">

<label>Kategori</label>

<input
type="text"
name="kategori"
class="form-control">

</div>

<div class="mb-3">

<label>Produk Yang Dijual</label>

<textarea
name="produk"
rows="5"
class="form-control"></textarea>

</div>

<button
type="submit"
name="daftar"
class="btn btn-success">

Daftar Sekarang

</button>

</form>

</div>

<?php
include "../includes/footer.php";
?>