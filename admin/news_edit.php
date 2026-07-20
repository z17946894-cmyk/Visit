<?php

session_start();

include "../config/koneksi.php";

$id = $_GET['id'];

$data = mysqli_fetch_array(
mysqli_query($conn,"
SELECT *
FROM news
WHERE id='$id'
")
);

if(isset($_POST['update']))
{
    $judul =
    mysqli_real_escape_string(
        $conn,
        $_POST['judul']
    );

    $isi =
    mysqli_real_escape_string(
        $conn,
        $_POST['isi']
    );

    if($_FILES['gambar']['name']!="")
    {
        $gambar =
        time().'_'.
        $_FILES['gambar']['name'];

        move_uploaded_file(
            $_FILES['gambar']['tmp_name'],
            "../uploads/news/".$gambar
        );

        mysqli_query($conn,"
        UPDATE news
        SET
        judul='$judul',
        isi='$isi',
        gambar='$gambar'
        WHERE id='$id'
        ");
    }
    else
    {
        mysqli_query($conn,"
        UPDATE news
        SET
        judul='$judul',
        isi='$isi'
        WHERE id='$id'
        ");
    }

    header("Location: news.php");
}

include "../includes/header.php";

?>

<div class="container mt-5">

<h2>Edit News</h2>

<form
method="POST"
enctype="multipart/form-data">

<div class="mb-3">

<label>Judul</label>

<input
type="text"
name="judul"
value="<?php echo $data['judul']; ?>"
class="form-control">

</div>

<div class="mb-3">

<label>Isi</label>

<textarea
name="isi"
rows="10"
class="form-control"><?php echo $data['isi']; ?></textarea>

</div>

<div class="mb-3">

<img
src="../uploads/news/<?php echo $data['gambar']; ?>"
width="200">

</div>

<div class="mb-3">

<label>Ganti Gambar</label>

<input
type="file"
name="gambar"
class="form-control">

</div>

<button
type="submit"
name="update"
class="btn btn-primary">

Update

</button>

</form>

</div>

<?php
include "../includes/footer.php";
?>