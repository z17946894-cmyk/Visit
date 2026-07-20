<?php

include "../config/koneksi.php";
include "../includes/header.php";

if(isset($_POST['kirim']))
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

    $lama_usaha = mysqli_real_escape_string(
        $conn,
        $_POST['lama_usaha']
    );

    $omzet_bulanan = mysqli_real_escape_string(
        $conn,
        $_POST['omzet_bulanan']
    );

    $kebutuhan_dana = mysqli_real_escape_string(
        $conn,
        $_POST['kebutuhan_dana']
    );

    $tujuan_pendanaan = mysqli_real_escape_string(
        $conn,
        $_POST['tujuan_pendanaan']
    );

    $proposal = "";

    if($_FILES['proposal']['name'] != "")
    {
        $proposal =
        time().'_'.
        $_FILES['proposal']['name'];

        move_uploaded_file(
            $_FILES['proposal']['tmp_name'],
            "../uploads/proposal/".$proposal
        );
    }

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
        tujuan_pendanaan,
        proposal
    )
    VALUES
    (
        '$nama_usaha',
        '$nama_pemilik',
        '$whatsapp',
        '$email',
        '$lama_usaha',
        '$omzet_bulanan',
        '$kebutuhan_dana',
        '$tujuan_pendanaan',
        '$proposal'
    )
    ");

    echo "
    <script>
    alert('Pengajuan berhasil dikirim');
    window.location='investment.php';
    </script>
    ";
}

?>

<div class="container mt-5">

<h2>
UMKM Investment & Funding
</h2>

<hr>

<h4>
Tentang Program
</h4>

<p>

Program ini membantu UMKM Batam mendapatkan
akses investor, pendanaan usaha,
dan peluang pengembangan bisnis.

</p>

<hr>

<h4>
Cara Kerja
</h4>

<ol>

<li>Mengisi formulir pengajuan.</li>

<li>Tim VISIT melakukan verifikasi.</li>

<li>Proposal dipelajari oleh investor.</li>

<li>UMKM yang lolos akan dihubungi.</li>

</ol>

<hr>

<h4>
FAQ
</h4>

<b>Apakah program ini gratis?</b>

<p>
Ya, pengajuan awal tidak dipungut biaya.
</p>

<b>Berapa lama proses review?</b>

<p>
Sekitar 7-14 hari kerja.
</p>

<hr>

<h3>
Form Pengajuan
</h3>

<form
method="POST"
enctype="multipart/form-data">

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

<label>Lama Usaha</label>

<input
type="text"
name="lama_usaha"
class="form-control">

</div>

<div class="mb-3">

<label>Omzet Bulanan</label>

<input
type="text"
name="omzet_bulanan"
class="form-control">

</div>

<div class="mb-3">

<label>Kebutuhan Dana</label>

<input
type="number"
name="kebutuhan_dana"
class="form-control">

</div>

<div class="mb-3">

<label>Tujuan Pendanaan</label>

<textarea
name="tujuan_pendanaan"
rows="5"
class="form-control"></textarea>

</div>

<div class="mb-3">

<label>Proposal PDF</label>

<input
type="file"
name="proposal"
accept=".pdf"
class="form-control">

</div>

<button
type="submit"
name="kirim"
class="btn btn-primary">

Kirim Pengajuan

</button>

</form>

</div>

<?php
include "../includes/footer.php";
?>