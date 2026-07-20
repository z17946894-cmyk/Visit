<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['id'])) {
    header("Location: ../loginn.php");
    exit;
}

$user_id = $_SESSION['id'];

// Ambil data user
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'");
$user = mysqli_fetch_assoc($user_query);

// Proses pendaftaran seller
if (isset($_POST['daftar'])) {
    $nama_toko = mysqli_real_escape_string($conn, $_POST['nama_toko']);
    $deskripsi_toko = mysqli_real_escape_string($conn, $_POST['deskripsi_toko']);
    $alamat_toko = mysqli_real_escape_string($conn, $_POST['alamat_toko']);
    $kategori_usaha = mysqli_real_escape_string($conn, $_POST['kategori_usaha']);
    $no_wa_bisnis = mysqli_real_escape_string($conn, $_POST['no_wa_bisnis']);
    
    // Upload foto toko
    $foto_toko = '';
    if ($_FILES['foto_toko']['name'] != "") {
        $ext = pathinfo($_FILES['foto_toko']['name'], PATHINFO_EXTENSION);
        $foto_toko = time() . "_" . uniqid() . "." . $ext;
        move_uploaded_file($_FILES['foto_toko']['tmp_name'], "../uploads/toko/" . $foto_toko);
    }
    
    // Upload surat izin usaha
    $surat_izin = '';
    if ($_FILES['surat_izin']['name'] != "") {
        $ext = pathinfo($_FILES['surat_izin']['name'], PATHINFO_EXTENSION);
        $surat_izin = time() . "_" . uniqid() . "." . $ext;
        move_uploaded_file($_FILES['surat_izin']['tmp_name'], "../uploads/izin/" . $surat_izin);
    }
    
    // Insert ke tabel sellers
    $insert = mysqli_query($conn, "
        INSERT INTO sellers (
            user_id, 
            nama_toko, 
            deskripsi_toko, 
            alamat_toko, 
            kategori_usaha, 
            no_wa_bisnis, 
            foto_toko, 
            surat_izin,
            status,
            created_at
        ) VALUES (
            '$user_id',
            '$nama_toko',
            '$deskripsi_toko',
            '$alamat_toko',
            '$kategori_usaha',
            '$no_wa_bisnis',
            '$foto_toko',
            '$surat_izin',
            'pending',
            NOW()
        )
    ");
    
    if ($insert) {
        echo "<script>
            alert('Pendaftaran sebagai seller berhasil dikirim! Silakan tunggu verifikasi dari admin.');
            window.location='index.php';
        </script>";
        exit;
    } else {
        echo "<script>
            alert('Gagal mendaftar: " . mysqli_error($conn) . "');
            history.back();
        </script>";
        exit;
    }
}

include "../includes/header.php";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar sebagai Seller - Marketplace Batam</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            --bg: #FAFAF8;
            --ink: #1C1C1A;
            --ink-soft: #6B6B63;
            --line: #E7E4DC;
            --surface: #FFFFFF;
            --radius: 10px;
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--ink);
        }

        .daftar-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem 1.5rem;
        }

        .page-header {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--line);
        }

        .page-header h1 {
            font-size: 2rem;
            font-weight: 800;
            color: var(--ink);
            margin: 0 0 0.5rem 0;
            letter-spacing: -1px;
        }

        .page-header p {
            color: var(--ink-soft);
            font-size: 0.95rem;
            margin: 0;
        }

        .form-wrapper {
            background: var(--surface);
            border-radius: var(--radius);
            border: 1px solid var(--line);
            padding: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: var(--ink);
            margin-bottom: 0.4rem;
            font-size: 0.9rem;
        }

        .form-group label .required {
            color: #dc3545;
            margin-left: 0.2rem;
        }

        .form-group .help-text {
            display: block;
            font-size: 0.8rem;
            color: var(--ink-soft);
            margin-top: 0.3rem;
        }

        .form-control {
            width: 100%;
            padding: 0.7rem 1rem;
            font-size: 1rem;
            border: 2px solid var(--line);
            border-radius: var(--radius);
            transition: all 0.3s ease;
            background: var(--bg);
            color: var(--ink);
            font-family: 'Inter', sans-serif;
        }

        .form-control:focus {
            outline: none;
            border-color: #C1632F;
            box-shadow: 0 0 0 3px rgba(193, 99, 47, 0.1);
            background: var(--surface);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23000000' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 12px;
            padding-right: 2.5rem;
            cursor: pointer;
        }

        input[type="file"].form-control {
            padding: 0.5rem;
            cursor: pointer;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        .alert-info {
            background: #f8f9fa;
            border-left: 4px solid #C1632F;
            padding: 1rem 1.2rem;
            margin-bottom: 1.5rem;
            border-radius: var(--radius);
            font-size: 0.9rem;
        }

        .alert-info i {
            color: #C1632F;
            margin-right: 0.5rem;
        }

        .btn-submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.8rem 2.5rem;
            background: var(--ink);
            color: #ffffff;
            border: none;
            border-radius: var(--radius);
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
        }

        .btn-submit:hover {
            opacity: 0.8;
            transform: translateY(-2px);
        }

        .btn-submit i {
            font-size: 1.1rem;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            color: var(--ink-soft);
            text-decoration: none;
            font-size: 0.9rem;
            margin-top: 1rem;
            transition: opacity 0.2s ease;
        }

        .btn-back:hover {
            opacity: 0.6;
        }

        @media (max-width: 768px) {
            .daftar-container {
                padding: 1rem;
            }

            .page-header h1 {
                font-size: 1.5rem;
            }

            .form-wrapper {
                padding: 1.2rem;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }
    </style>
</head>
<body>

<div class="daftar-container">

    <div class="page-header">
        <h1>📋 Daftar sebagai Seller</h1>
        <p>Isi data diri dan usaha Anda untuk menjadi seller di Marketplace Batam</p>
    </div>

    <div class="form-wrapper">

        <div class="alert-info">
            <i class="fas fa-info-circle"></i>
            <strong>Perhatian:</strong> Data Anda akan diverifikasi oleh admin sebelum akun seller Anda diaktifkan. Pastikan data yang Anda isi benar dan lengkap.
        </div>

        <form method="POST" enctype="multipart/form-data">

            <div class="form-group">
                <label>Nama Toko / Usaha <span class="required">*</span></label>
                <input type="text" name="nama_toko" class="form-control" placeholder="Contoh: Toko Sembako Jaya" required>
                <small class="help-text">Nama toko yang akan ditampilkan di marketplace</small>
            </div>

            <div class="form-group">
                <label>Kategori Usaha <span class="required">*</span></label>
                <select name="kategori_usaha" class="form-control" required>
                    <option value="">-- Pilih Kategori --</option>
                    <option value="Makanan & Minuman">🍔 Makanan & Minuman</option>
                    <option value="Fashion & Aksesoris">👗 Fashion & Aksesoris</option>
                    <option value="Elektronik">📱 Elektronik</option>
                    <option value="Kesehatan & Kecantikan">💄 Kesehatan & Kecantikan</option>
                    <option value="Otomotif">🚗 Otomotif</option>
                    <option value="Properti & Rumah Tangga">🏠 Properti & Rumah Tangga</option>
                    <option value="Jasa & Layanan">💼 Jasa & Layanan</option>
                    <option value="UMKM Lainnya">🏪 UMKM Lainnya</option>
                </select>
                <small class="help-text">Pilih kategori usaha yang sesuai</small>
            </div>

            <div class="form-group">
                <label>Deskripsi Toko / Usaha <span class="required">*</span></label>
                <textarea name="deskripsi_toko" class="form-control" placeholder="Jelaskan usaha Anda secara singkat..." required></textarea>
                <small class="help-text">Deskripsikan produk atau layanan yang Anda jual</small>
            </div>

            <div class="form-group">
                <label>Alamat Toko / Usaha <span class="required">*</span></label>
                <input type="text" name="alamat_toko" class="form-control" placeholder="Contoh: Jl. Raja H. Fisabilillah No. 123, Batam Center" required>
                <small class="help-text">Alamat lengkap toko atau usaha Anda</small>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Nomor WhatsApp Bisnis <span class="required">*</span></label>
                    <input type="text" name="no_wa_bisnis" class="form-control" placeholder="08123456789" value="<?php echo htmlspecialchars($user['no_hp'] ?? ''); ?>" required>
                    <small class="help-text">Nomor WhatsApp yang dapat dihubungi pembeli</small>
                </div>
                <div class="form-group">
                    <label>Email Bisnis</label>
                    <input type="email" name="email_bisnis" class="form-control" placeholder="email@bisnis.com" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                    <small class="help-text">Email khusus untuk bisnis (opsional)</small>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Foto Toko / Produk</label>
                    <input type="file" name="foto_toko" class="form-control" accept="image/*">
                    <small class="help-text">Upload foto toko atau produk unggulan (opsional)</small>
                </div>
                <div class="form-group">
                    <label>Surat Izin Usaha</label>
                    <input type="file" name="surat_izin" class="form-control" accept=".pdf,.jpg,.png">
                    <small class="help-text">Upload surat izin usaha (opsional, untuk verifikasi)</small>
                </div>
            </div>

            <div style="margin-top: 1.5rem;">
                <button type="submit" name="daftar" class="btn-submit">
                    <i class="fas fa-paper-plane"></i>
                    Kirim Pendaftaran
                </button>
            </div>

            <a href="index.php" class="btn-back">
                <i class="fas fa-arrow-left"></i>
                Kembali ke Marketplace
            </a>

        </form>
    </div>

</div>

<?php include "../includes/footer.php"; ?>
</body>
</html>