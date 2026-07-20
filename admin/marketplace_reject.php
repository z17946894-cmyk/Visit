<?php

session_start();

include "../config/koneksi.php";
include "../includes/log_activity.php";

// Cek apakah user sudah login
if(!isset($_SESSION['id']))
{
    header("Location: ../loginn.php");
    exit;
}

// Cek apakah user memiliki role admin
if($_SESSION['role'] != 'admin')
{
    header("Location: ../index.php");
    exit;
}

$id = $_GET['id'];

// Validasi ID tidak kosong
if(empty($id))
{
    header("Location: marketplace.php");
    exit;
}

if(isset($_POST['tolak']))
{
    $alasan =
    mysqli_real_escape_string(
        $conn,
        $_POST['alasan']
    );

    // Ambil data postingan sebelum update
    $post = mysqli_fetch_array(
        mysqli_query($conn,"
        SELECT *
        FROM marketplace_posts
        WHERE id='$id'
        ")
    );

    mysqli_query($conn,"
    UPDATE marketplace_posts
    SET
    moderation_status='rejected',
    reject_reason='$alasan'
    WHERE id='$id'
    ");

    // ========================================== //
    // KIRIM NOTIFIKASI KE USER
    // ========================================== //
    mysqli_query($conn,"
    INSERT INTO notifications
    (
    user_id,
    title,
    message,
    url
    )
    VALUES
    (
    '".$post['user_id']."',
    'Iklan Ditolak',
    'Alasan: ".$alasan."',
    '/visit/profile/profile.php'
    )
    ");

    // Log aktivitas
    logActivity(
        $conn,
        $_SESSION['id'],
        'Reject Marketplace',
        'Marketplace ID : '.$id.' - Alasan: '.$alasan
    );

    header("Location: marketplace.php");
    exit;
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Reject Marketplace Listing</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-danger text-white">
                        <h4 class="mb-0">Tolak Listing</h4>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Alasan Penolakan</label>
                                <textarea
                                    name="alasan"
                                    rows="6"
                                    class="form-control"
                                    placeholder="Masukkan alasan penolakan..."
                                    required></textarea>
                                <small class="text-muted">
                                    Alasan ini akan dikirimkan ke pengguna sebagai notifikasi
                                </small>
                            </div>

                            <button
                                type="submit"
                                name="tolak"
                                class="btn btn-danger w-100"
                                onclick="return confirm('Yakin ingin menolak listing ini?')">
                                Tolak Listing
                            </button>

                            <a
                                href="marketplace.php"
                                class="btn btn-secondary w-100 mt-2">
                                Batal
                            </a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>