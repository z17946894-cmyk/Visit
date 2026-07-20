<?php

session_start();

include "../config/koneksi.php";

$id = $_GET['id'];

$data = mysqli_fetch_array(
mysqli_query($conn,"
SELECT *
FROM events
WHERE id='$id'
")
);

if(isset($_POST['update']))
{
    $nama_event = $_POST['nama_event'];
    $deskripsi = $_POST['deskripsi'];
    $lokasi = $_POST['lokasi'];
    $tanggal = $_POST['tanggal'];
    $biaya = $_POST['biaya'];

    if($_FILES['gambar']['name']!="")
    {
        $gambar =
        time().'_'.
        $_FILES['gambar']['name'];

        move_uploaded_file(
        $_FILES['gambar']['tmp_name'],
        "../uploads/events/".$gambar
        );

        mysqli_query($conn,"
        UPDATE events
        SET
        nama_event='$nama_event',
        deskripsi='$deskripsi',
        lokasi='$lokasi',
        tanggal='$tanggal',
        biaya='$biaya',
        gambar='$gambar'
        WHERE id='$id'
        ");
    }
    else
    {
        mysqli_query($conn,"
        UPDATE events
        SET
        nama_event='$nama_event',
        deskripsi='$deskripsi',
        lokasi='$lokasi',
        tanggal='$tanggal',
        biaya='$biaya'
        WHERE id='$id'
        ");
    }

    header("Location:event.php");
}

include "../includes/header.php";

?>

<div class="container mt-5">

<h2>Edit Event</h2>

<form method="POST" enctype="multipart/form-data">

<input
type="text"
name="nama_event"
value="<?php echo $data['nama_event']; ?>"
class="form-control mb-3">

<textarea
name="deskripsi"
rows="8"
class="form-control mb-3"><?php echo $data['deskripsi']; ?></textarea>

<input
type="text"
name="lokasi"
value="<?php echo $data['lokasi']; ?>"
class="form-control mb-3">

<input
type="date"
name="tanggal"
value="<?php echo $data['tanggal']; ?>"
class="form-control mb-3">

<input
type="number"
name="biaya"
value="<?php echo $data['biaya']; ?>"
class="form-control mb-3">

<img
src="../uploads/events/<?php echo $data['gambar']; ?>"
width="200"
class="mb-3">

<input
type="file"
name="gambar"
class="form-control mb-3">

<button
type="submit"
name="update"
class="btn btn-primary">

Update Event

</button>

</form>

</div>

<?php
include "../includes/footer.php";
?>