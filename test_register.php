<?php
session_start();
include "config/koneksi.php";

$error_message = '';
$success_message = '';

if (isset($_POST['register'])) {
    
    // Ambil data dari form
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $no_hp = trim($_POST['no_hp'] ?? '');
    $role = $_POST['role'] ?? 'user';
    
    // Validasi sederhana
    if (empty($nama_lengkap) || empty($email) || empty($password) || empty($confirm_password)) {
        $error_message = "Semua field wajib diisi!";
    } elseif ($password !== $confirm_password) {
        $error_message = "Konfirmasi password tidak cocok!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Format email tidak valid!";
    } else {
        
        // Cek email sudah terdaftar
        $check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email'");
        if (mysqli_num_rows($check) > 0) {
            $error_message = "Email sudah terdaftar!";
        } else {
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Query INSERT langsung (tanpa prepared statement untuk test)
            $query = "INSERT INTO users (
                nama_lengkap, 
                email, 
                password, 
                login_provider, 
                no_hp, 
                role, 
                status, 
                email_verified, 
                created_at
            ) VALUES (
                '$nama_lengkap', 
                '$email', 
                '$hashed_password', 
                'local', 
                '$no_hp', 
                '$role', 
                'aktif', 
                0, 
                NOW()
            )";
            
            // Eksekusi query
            if (mysqli_query($conn, $query)) {
                $success_message = "Registrasi berhasil! Silakan login.";
                $_POST = []; // Reset form
            } else {
                $error_message = "Registrasi gagal: " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Register</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3>Test Registrasi</h3>
                </div>
                <div class="card-body">
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger"><?php echo $error_message; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success_message): ?>
                        <div class="alert alert-success"><?php echo $success_message; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="mb-3">
                            <label>Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Konfirmasi Password</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>No HP</label>
                            <input type="text" name="no_hp" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label>Role</label>
                            <select name="role" class="form-control">
                                <option value="user">User</option>
                                <option value="seller">Seller</option>
                            </select>
                        </div>
                        <button type="submit" name="register" class="btn btn-primary">Register</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>