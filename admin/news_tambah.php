<?php

session_start();

include "../config/koneksi.php";

if(isset($_POST['simpan']))
{
    $judul = mysqli_real_escape_string(
        $conn,
        $_POST['judul']
    );

    $isi = mysqli_real_escape_string(
        $conn,
        $_POST['isi']
    );

    $gambar = "";

    if($_FILES['gambar']['name']!="")
    {
        $gambar =
        time().'_'.
        $_FILES['gambar']['name'];

        move_uploaded_file(
            $_FILES['gambar']['tmp_name'],
            "../uploads/news/".$gambar
        );
    }

    mysqli_query($conn,"
    INSERT INTO news
    (
        judul,
        isi,
        gambar
    )
    VALUES
    (
        '$judul',
        '$isi',
        '$gambar'
    )
    ");

    header("Location: news.php");
}

include "../includes/header.php";

?>

<div class="container mt-5">

<h2>
Tambah News
</h2>

<form
method="POST"
enctype="multipart/form-data">

<div class="mb-3">

<label>Judul</label>

<input
type="text"
name="judul"
class="form-control"
required>

</div>

<div class="mb-3">

<label>Isi Berita</label>

<textarea
name="isi"
rows="10"
class="form-control"
required></textarea>

</div>

<div class="mb-3">

<label>Gambar</label>

<input
type="file"
name="gambar"
class="form-control">

</div>

<button
type="submit"
name="simpan"
class="btn btn-success">

Simpan

</button>

</form>

</div>

<?php
include "../includes/footer.php";
?>