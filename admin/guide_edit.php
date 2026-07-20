<?php

session_start();

include "../config/koneksi.php";

$id = $_GET['id'];

$data = mysqli_fetch_array(
mysqli_query($conn,"
SELECT *
FROM guides
WHERE id='$id'
")
);

if(isset($_POST['update']))
{
    $judul = $_POST['judul'];
    $isi = $_POST['isi'];
    $lokasi = $_POST['lokasi'];
    $kategori = $_POST['kategori'];

    if($_FILES['gambar']['name']!="")
    {
        $gambar =
        time().'_'.
        $_FILES['gambar']['name'];

        move_uploaded_file(
            $_FILES['gambar']['tmp_name'],
            "../uploads/guides/".$gambar
        );

        mysqli_query($conn,"
        UPDATE guides
        SET
        judul='$judul',
        isi='$isi',
        lokasi='$lokasi',
        kategori='$kategori',
        gambar='$gambar'
        WHERE id='$id'
        ");
    }
    else
    {
        mysqli_query($conn,"
        UPDATE guides
        SET
        judul='$judul',
        isi='$isi',
        lokasi='$lokasi',
        kategori='$kategori'
        WHERE id='$id'
        ");
    }

    header("Location: guide.php");
}

include "../includes/header.php";

?>

<div class="container mt-5">

<h2>Edit Guide</h2>

<form
method="POST"
enctype="multipart/form-data">

<input
type="text"
name="judul"
value="<?php echo $data['judul']; ?>"
class="form-control mb-3">

<select
name="kategori"
class="form-control mb-3">

<option value="Wisata">
Wisata
</option>

<option value="Kuliner">
Kuliner
</option>

<option value="Activity">
Activity
</option>

</select>

<input
type="text"
name="lokasi"
value="<?php echo $data['lokasi']; ?>"
class="form-control mb-3">

<textarea
name="isi"
rows="10"
class="form-control mb-3"><?php echo $data['isi']; ?></textarea>

<img
src="../uploads/guides/<?php echo $data['gambar']; ?>"
width="200">

<input
type="file"
name="gambar"
class="form-control mt-3">

<button
type="submit"
name="update"
class="btn btn-primary mt-3">

Update

</button>

</form>

</div>

<?php
include "../includes/footer.php";
?>