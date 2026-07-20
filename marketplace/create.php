<?php

session_start();

include "../config/koneksi.php";

if(!isset($_SESSION['id']))
{
    header("Location: ../loginn.php");
    exit;
}

$user_id = $_SESSION['id'];

if(isset($_POST['submit']))
{
    $judul = mysqli_real_escape_string(
        $conn,
        $_POST['judul']
    );

    $harga = mysqli_real_escape_string(
        $conn,
        $_POST['harga']
    );

    $lokasi = mysqli_real_escape_string(
        $conn,
        $_POST['lokasi']
    );

    $kota = mysqli_real_escape_string(
        $conn,
        $_POST['kota']
    );

    $kondisi = mysqli_real_escape_string(
        $conn,
        $_POST['kondisi']
    );

    $nomor_wa = mysqli_real_escape_string(
        $conn,
        $_POST['nomor_wa']
    );

    $deskripsi = mysqli_real_escape_string(
        $conn,
        $_POST['deskripsi']
    );

    $kategori_id = (int)$_POST['kategori_id'];

    $gambar = "";

    if($_FILES['gambar']['name'] != "")
    {
        $gambar =
        time()."_".$_FILES['gambar']['name'];

        move_uploaded_file(
            $_FILES['gambar']['tmp_name'],
            "../uploads/marketplace/".$gambar
        );
    }

    mysqli_query($conn,"
    INSERT INTO marketplace_posts
    (
        user_id,
        kategori_id,
        judul,
        harga,
        lokasi,
        kota,
        deskripsi,
        gambar,
        kondisi,
        nomor_wa,
        status
    )
    VALUES
    (
        '$user_id',
        '$kategori_id',
        '$judul',
        '$harga',
        '$lokasi',
        '$kota',
        '$deskripsi',
        '$gambar',
        '$kondisi',
        '$nomor_wa',
        'pending'
    )
    ");

    echo "
    <script>
    alert('Postingan berhasil dibuat dan menunggu persetujuan admin');
    window.location='../profile/profile.php';
    </script>
    ";
    exit;
}

include "../includes/header.php";

?>

<div class="container mt-5">

    <div class="row justify-content-center">

        <div class="col-md-8">

            <div class="card">

                <div class="card-header">

                    <h3>Buat Postingan Marketplace</h3>

                </div>

                <div class="card-body">

                    <form method="POST" enctype="multipart/form-data">

                        <div class="mb-3">

                            <label>Kategori</label>

                            <select
                            name="kategori_id"
                            class="form-control"
                            required>

                                <option value="">
                                    -- Pilih Kategori --
                                </option>

                                <?php

                                $kategori = mysqli_query(
                                    $conn,
                                    "SELECT * FROM marketplace_categories ORDER BY nama_kategori ASC"
                                );

                                while($k=mysqli_fetch_array($kategori))
                                {
                                ?>

                                <option value="<?php echo $k['id']; ?>">

                                    <?php echo $k['nama_kategori']; ?>

                                </option>

                                <?php
                                }
                                ?>

                            </select>

                        </div>

                        <div class="mb-3">

                            <label>Judul Produk</label>

                            <input
                            type="text"
                            name="judul"
                            class="form-control"
                            required>

                        </div>

                        <div class="mb-3">

                            <label>Harga</label>

                            <input
                            type="number"
                            name="harga"
                            class="form-control"
                            required>

                        </div>

                        <div class="mb-3">

                            <label>Kondisi</label>

                            <select
                            name="kondisi"
                            class="form-control"
                            required>

                                <option value="Baru">Baru</option>
                                <option value="Bekas">Bekas</option>

                            </select>

                        </div>

                        <div class="mb-3">

                            <label>Nomor WhatsApp</label>

                            <input
                            type="text"
                            name="nomor_wa"
                            class="form-control"
                            required>

                        </div>

                        <div class="mb-3">

                            <label>Lokasi</label>

                            <input
                            type="text"
                            name="lokasi"
                            class="form-control"
                            placeholder="Contoh: Batam Center"
                            required>

                        </div>

                        <div class="mb-3">

                            <label>Kota</label>

                            <input
                            type="text"
                            name="kota"
                            class="form-control"
                            value="Batam">

                        </div>

                        <div class="mb-3">

                            <label>Deskripsi</label>

                            <textarea
                            name="deskripsi"
                            rows="5"
                            class="form-control"
                            required></textarea>

                        </div>

                        <div class="mb-3">

                            <label>Foto Produk</label>

                            <input
                            type="file"
                            name="gambar"
                            class="form-control"
                            accept="image/*">

                        </div>

                        <button
                        type="submit"
                        name="submit"
                        class="btn btn-primary">

                            Posting Sekarang

                        </button>

                        <a
                        href="../profile/profile.php"
                        class="btn btn-secondary">

                            Kembali

                        </a>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>

<?php
include "../includes/footer.php";
?>