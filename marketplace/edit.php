<?php

session_start();

include "../config/koneksi.php";

if(!isset($_SESSION['id']))
{
    header("Location: ../loginn.php");
}

$id = $_GET['id'];

$data = mysqli_query($conn,"
SELECT *
FROM marketplace_posts
WHERE id='$id'
AND user_id='".$_SESSION['id']."'
");

$post = mysqli_fetch_array($data);

if(isset($_POST['update']))
{
    $judul = $_POST['judul'];
    $harga = $_POST['harga'];
    $deskripsi = $_POST['deskripsi'];
    $latitude = $_POST['latitude'];
    $longitude = $_POST['longitude'];

    mysqli_query($conn,"
    UPDATE marketplace_posts
    SET
    judul='$judul',
    harga='$harga',
    deskripsi='$deskripsi',
    latitude='$latitude',
    longitude='$longitude',
    status='pending'
    WHERE id='$id'
    ");

    echo "
    <script>
    alert('Iklan berhasil diperbarui');
    window.location='../profile/profile.php';
    </script>
    ";
}

include "../includes/header.php";
?>

<style>
/* ============================================ */
/* EDIT PAGE STYLES */
/* ============================================ */
.edit-page {
    max-width: 800px;
    margin: 0 auto;
    padding-bottom: 3rem;
}

/* ============================================ */
/* PAGE HEADER */
/* ============================================ */
.edit-page .page-header {
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #e8e8e8;
    position: relative;
}

.edit-page .page-header::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 60px;
    height: 2px;
    background-color: #007bff;
}

.edit-page .page-header h2 {
    font-size: 2rem;
    font-weight: 700;
    color: #000000;
    margin: 0;
    letter-spacing: -0.5px;
}

.edit-page .page-header .subtitle {
    color: #666666;
    font-size: 1rem;
    margin-top: 0.5rem;
    margin-bottom: 0;
}

/* ============================================ */
/* FORM STYLING */
/* ============================================ */
.edit-page .form-wrapper {
    background: #ffffff;
    border-radius: 0.75rem;
    padding: 2rem;
    border: 1px solid #e8e8e8;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.edit-page .form-group {
    margin-bottom: 1.5rem;
}

.edit-page .form-group label {
    display: block;
    font-weight: 600;
    color: #333333;
    margin-bottom: 0.4rem;
    font-size: 0.95rem;
}

.edit-page .form-group label .required {
    color: #dc3545;
    margin-left: 0.2rem;
}

.edit-page .form-control {
    width: 100%;
    padding: 0.6rem 0.9rem;
    font-size: 1rem;
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
    transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    background-color: #fafafa;
}

.edit-page .form-control:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.15);
    background-color: #ffffff;
    outline: none;
}

.edit-page .form-control:hover {
    border-color: #007bff;
}

.edit-page textarea.form-control {
    resize: vertical;
    min-height: 120px;
}

/* ============================================ */
/* FORM ROW (Latitude & Longitude) */
/* ============================================ */
.edit-page .form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

/* ============================================ */
/* HELP TEXT */
/* ============================================ */
.edit-page .help-text {
    display: block;
    font-size: 0.8rem;
    color: #6c757d;
    margin-top: 0.3rem;
}

.edit-page .help-text i {
    margin-right: 0.25rem;
}

/* ============================================ */
/* BUTTONS */
/* ============================================ */
.edit-page .btn-group {
    display: flex;
    gap: 1rem;
    margin-top: 0.5rem;
}

.edit-page .btn-update {
    display: inline-block;
    padding: 0.7rem 2.5rem;
    background-color: #007bff;
    color: #ffffff;
    border: 1px solid #007bff;
    border-radius: 0.375rem;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    flex: 1;
}

.edit-page .btn-update:hover {
    background-color: #0056b3;
    border-color: #004085;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
}

.edit-page .btn-update:active {
    transform: translateY(0);
}

.edit-page .btn-back {
    display: inline-block;
    padding: 0.7rem 2rem;
    background-color: #6c757d;
    color: #ffffff;
    border: 1px solid #6c757d;
    border-radius: 0.375rem;
    font-size: 1rem;
    font-weight: 600;
    text-decoration: none;
    text-align: center;
    transition: all 0.3s ease;
    flex: 0.5;
}

.edit-page .btn-back:hover {
    background-color: #5a6268;
    border-color: #545b62;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(108, 117, 125, 0.3);
    color: #ffffff;
}

/* ============================================ */
/* RESPONSIVE */
/* ============================================ */
@media (max-width: 768px) {
    .edit-page {
        padding-left: 15px;
        padding-right: 15px;
    }

    .edit-page .form-wrapper {
        padding: 1.25rem;
    }

    .edit-page .page-header h2 {
        font-size: 1.5rem;
    }

    .edit-page .form-row {
        grid-template-columns: 1fr;
        gap: 0;
    }

    .edit-page .btn-group {
        flex-direction: column;
    }

    .edit-page .btn-update,
    .edit-page .btn-back {
        width: 100%;
        flex: 1;
    }
}

@media (max-width: 480px) {
    .edit-page .form-wrapper {
        padding: 1rem;
    }

    .edit-page .page-header h2 {
        font-size: 1.3rem;
    }

    .edit-page .form-group label {
        font-size: 0.9rem;
    }

    .edit-page .form-control {
        padding: 0.5rem 0.75rem;
        font-size: 0.95rem;
    }
}
</style>

<!-- ============================================ -->
<!-- EDIT PAGE -->
<!-- ============================================ -->
<div class="container mt-4 edit-page">

    <div class="page-header">
        <h2>Edit Iklan</h2>
        <p class="subtitle">Perbarui informasi iklan Anda di Marketplace Batam</p>
    </div>

    <div class="form-wrapper">

        <form method="POST">

            <div class="form-group">
                <label>Judul Iklan <span class="required">*</span></label>
                <input type="text" name="judul" class="form-control" value="<?php echo $post['judul']; ?>" required>
            </div>

            <div class="form-group">
                <label>Harga <span class="required">*</span></label>
                <input type="number" name="harga" class="form-control" value="<?php echo $post['harga']; ?>" required>
            </div>

            <div class="form-group">
                <label>Deskripsi <span class="required">*</span></label>
                <textarea name="deskripsi" rows="8" class="form-control" required><?php echo $post['deskripsi']; ?></textarea>
            </div>

            <!-- ========================================== -->
            <!-- LATITUDE & LONGITUDE - DITAMBAHKAN -->
            <!-- ========================================== -->
            <div class="form-row">
                <div class="form-group">
                    <label>Latitude</label>
                    <input type="text" name="latitude" class="form-control" value="<?php echo $post['latitude']; ?>" placeholder="Contoh: 1.1300">
                    <small class="help-text">
                        <i class="fas fa-info-circle"></i> 
                        Koordinat lintang lokasi Anda
                    </small>
                </div>

                <div class="form-group">
                    <label>Longitude</label>
                    <input type="text" name="longitude" class="form-control" value="<?php echo $post['longitude']; ?>" placeholder="Contoh: 104.0530">
                    <small class="help-text">
                        <i class="fas fa-info-circle"></i> 
                        Koordinat bujur lokasi Anda
                    </small>
                </div>
            </div>

            <div class="btn-group">
                <button type="submit" name="update" class="btn-update">
                    <i class="fas fa-save"></i> Update Iklan
                </button>
                <a href="../profile/profile.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>

        </form>

    </div>

</div>

<?php
include "../includes/footer.php";
?>