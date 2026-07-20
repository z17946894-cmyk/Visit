<?php
session_start();
include "config/koneksi.php";

$error_message = '';
$success_message = '';

if (isset($_POST['register'])) {

    // Ambil data dari form
    $nama_lengkap     = trim($_POST['nama_lengkap'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $no_hp            = trim($_POST['no_hp'] ?? '');
    $role             = $_POST['role'] ?? 'user';

    // Validasi sederhana
    if (empty($nama_lengkap) || empty($email) || empty($password) || empty($confirm_password)) {
        $error_message = "Semua field wajib diisi!";
    } elseif ($password !== $confirm_password) {
        $error_message = "Konfirmasi password tidak cocok!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Format email tidak valid!";
    } else {

        // Cek email sudah terdaftar (prepared statement -> mencegah SQL Injection)
        $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($check, "s", $email);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) > 0) {
            $error_message = "Email sudah terdaftar!";
        } else {

            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Query INSERT dengan prepared statement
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
            ) VALUES (?, ?, ?, 'local', ?, ?, 'aktif', 0, NOW())";

            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param(
                $stmt,
                "sssss",
                $nama_lengkap,
                $email,
                $hashed_password,
                $no_hp,
                $role
            );

            if (mysqli_stmt_execute($stmt)) {
                $success_message = "Registrasi berhasil! Silakan login.";
                $_POST = []; // Reset form
            } else {
                $error_message = "Registrasi gagal: " . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
        }
        mysqli_stmt_close($check);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daftar VISIT</title>
<link rel="icon" href="images/logo2..png" type="image/png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    html, body {
        height: 100%;
        overflow: hidden;
        font-family: 'Inter', sans-serif !important;
    }

    body {
        height: 100vh;
        background: #e8eaed;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    /* ===== CARD LUAR ===== */
    .outer-card {
        width: 100%;
        max-width: 960px;
        height: 100%;
        max-height: 640px;
        background: #ffffff;
        border-radius: 28px;
        box-shadow: 0 30px 70px rgba(0, 0, 0, 0.18);
        display: flex;
        overflow: hidden;
        animation: fadeUp 0.6s ease-out;
    }

    @keyframes fadeUp {
        from { opacity: 0; transform: translateY(24px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    /* ===== PANEL ILUSTRASI (kiri) ===== */
    .illustration-panel {
        position: relative;
        width: 46%;
        min-width: 300px;
        background: url('images/foto_2.jpg') no-repeat center center;
        background-size: cover;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        padding: 48px 40px;
    }

    .illustration-panel::before {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(8,16,30,0.65) 0%, rgba(8,16,30,0.1) 35%, rgba(8,16,30,0.15) 60%, rgba(8,16,30,0.7) 100%);
    }

    .welcome-block {
        position: relative;
        z-index: 1;
    }

    .welcome-text {
        display: block;
        color: #ffffff;
        font-size: 40px;
        font-weight: 800;
        letter-spacing: 8px;
        text-transform: uppercase;
        line-height: 1.15;
        text-shadow: 0 4px 20px rgba(0,0,0,0.45);
    }

    .welcome-sub {
        display: block;
        margin-top: 14px;
        color: rgba(255,255,255,0.85);
        font-size: 14.5px;
        font-weight: 400;
        letter-spacing: 0.3px;
        max-width: 300px;
        line-height: 1.6;
        text-shadow: 0 2px 8px rgba(0,0,0,0.35);
    }

    /* ===== PANEL FORM (kanan) ===== */
    .form-panel {
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: 28px 56px;
        overflow-y: auto;
    }

    .form-inner {
        width: 100%;
        max-width: 340px;
        margin: 0 auto;
    }

    .form-logo {
        display: flex;
        justify-content: center;
        margin-bottom: -30px;
        position: relative;
        z-index: 1;
    }

    .form-logo img {
        width: 88px;
        height: 88px;
        border-radius: 20px;
        object-fit: cover;
    }

    .form-title {
        position: relative;
        z-index: 2;
        text-shadow:
            0 0 14px #ffffff,
            0 0 14px #ffffff,
            0 0 8px #ffffff;
        font-size: 26px;
        font-weight: 700;
        color: #0d1b2a;
        text-align: center;
        margin-bottom: 4px;
    }

    .form-subtitle {
        text-align: center;
        color: #9aa3ab;
        font-size: 12.5px;
        margin-bottom: 18px;
    }

    .error-message,
    .success-message {
        padding: 10px 14px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 20px;
        animation: shake 0.5s ease;
    }

    .error-message {
        background: #fdeceb;
        border: 1px solid #f3b9b4;
        color: #c0392b;
    }

    .success-message {
        background: #eafaf0;
        border: 1px solid #a9e6c1;
        color: #1e8e4e;
    }

    .error-message i,
    .success-message i {
        font-size: 14px;
    }

    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-6px); }
        75% { transform: translateX(6px); }
    }

    /* Input gaya minimalis: garis bawah saja */
    .form-group {
        margin-bottom: 16px;
    }

    .input-underline {
        position: relative;
    }

    .input-underline input,
    .input-underline select {
        width: 100%;
        border: none;
        border-bottom: 1.5px solid #d7dbe0;
        padding: 6px 30px 8px 0;
        font-size: 15px;
        font-family: 'Inter', sans-serif;
        color: #0d1b2a;
        background: transparent;
        outline: none;
        transition: border-color 0.25s ease;
        appearance: none;
        -webkit-appearance: none;
        border-radius: 0;
    }

    .input-underline select {
        cursor: pointer;
        background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'><path d='M1 1l5 5 5-5' stroke='%239aa3ab' stroke-width='1.5' fill='none' fill-rule='evenodd'/></svg>");
        background-repeat: no-repeat;
        background-position: right 4px center;
    }

    .input-underline input::placeholder {
        color: #9aa3ab;
        font-weight: 400;
    }

    .input-underline input:focus,
    .input-underline select:focus {
        border-bottom-color: #0d2b4e;
    }

    .input-underline input.error {
        border-bottom-color: #dc2626;
    }

    .toggle-password {
        position: absolute;
        right: 0;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: #9aa3ab;
        cursor: pointer;
        font-size: 14px;
        padding: 4px;
    }

    .toggle-password:hover {
        color: #0d2b4e;
    }

    .btn-register {
        width: 100%;
        padding: 13px;
        background: #0d2b4e;
        color: #ffffff;
        border: none;
        border-radius: 30px;
        font-size: 14.5px;
        font-weight: 700;
        font-family: 'Inter', sans-serif;
        letter-spacing: 0.3px;
        cursor: pointer;
        transition: all 0.25s ease;
        margin: 8px 0 16px;
        box-shadow: 0 10px 24px rgba(13, 43, 78, 0.28);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .btn-register:hover {
        background: #123b68;
        transform: translateY(-1px);
        box-shadow: 0 14px 28px rgba(13, 43, 78, 0.35);
    }

    .btn-register:active {
        transform: translateY(0);
    }

    .btn-register:disabled {
        opacity: 0.7;
        cursor: not-allowed;
        transform: none !important;
    }

    .spinner {
        display: none;
        width: 18px;
        height: 18px;
        border: 2px solid rgba(255,255,255,0.35);
        border-top: 2px solid #ffffff;
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }

    .btn-register.loading .btn-text {
        display: none;
    }

    .btn-register.loading .spinner {
        display: block;
    }

    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }

    .login-link {
        text-align: center;
    }

    .login-link p {
        color: #5c6773;
        font-size: 13px;
    }

    .login-link a {
        color: #1e56a0;
        font-weight: 700;
        text-decoration: none;
    }

    .login-link a:hover {
        text-decoration: underline;
    }

    @media (max-width: 760px) {
        .outer-card {
            flex-direction: column;
            min-height: 0;
        }

        .illustration-panel {
            width: 100%;
            min-height: 200px;
            padding: 28px 28px;
        }

        .welcome-text {
            font-size: 26px;
            letter-spacing: 5px;
        }

        .welcome-sub {
            font-size: 13px;
            max-width: none;
        }

        .form-panel {
            padding: 40px 28px;
        }
    }
</style>
</head>
<body>

<div class="outer-card">

    <!-- Panel Ilustrasi -->
    <div class="illustration-panel">
        <div class="welcome-block">
            <span class="welcome-text">Join Us</span>
            <span class="welcome-sub">Buat akun dan mulai jelajahi destinasi terbaik di Batam bersama kami.</span>
        </div>
    </div>

    <!-- Panel Form -->
    <div class="form-panel">
        <div class="form-inner">

            <div class="form-logo">
                <img src="images/logo2..png" alt="Logo VISIT">
            </div>
            <h1 class="form-title">Registrasi</h1>
            <p class="form-subtitle">Isi data di bawah untuk membuat akun baru</p>

            <form method="POST" id="registerForm">

                <!-- Error Message -->
                <?php if ($error_message): ?>
                <div class="error-message" id="errorMessage">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error_message); ?></span>
                </div>
                <?php endif; ?>

                <!-- Success Message -->
                <?php if ($success_message): ?>
                <div class="success-message" id="successMessage">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo htmlspecialchars($success_message); ?></span>
                </div>
                <?php endif; ?>

                <!-- Nama Lengkap -->
                <div class="form-group input-underline">
                    <input
                        type="text"
                        name="nama_lengkap"
                        id="nama_lengkap"
                        placeholder="Nama Lengkap"
                        value="<?php echo htmlspecialchars($_POST['nama_lengkap'] ?? ''); ?>"
                        required
                        autocomplete="name"
                    >
                </div>

                <!-- Email -->
                <div class="form-group input-underline">
                    <input
                        type="email"
                        name="email"
                        id="email"
                        placeholder="Email"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                        required
                        autocomplete="email"
                    >
                </div>

                <!-- Password -->
                <div class="form-group input-underline">
                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Password"
                        required
                        autocomplete="new-password"
                    >
                    <button type="button" class="toggle-password" data-target="password" aria-label="Toggle password visibility">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>

                <!-- Konfirmasi Password -->
                <div class="form-group input-underline">
                    <input
                        type="password"
                        name="confirm_password"
                        id="confirm_password"
                        placeholder="Konfirmasi Password"
                        required
                        autocomplete="new-password"
                    >
                    <button type="button" class="toggle-password" data-target="confirm_password" aria-label="Toggle password visibility">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>

                <!-- No HP -->
                <div class="form-group input-underline">
                    <input
                        type="text"
                        name="no_hp"
                        id="no_hp"
                        placeholder="No HP"
                        value="<?php echo htmlspecialchars($_POST['no_hp'] ?? ''); ?>"
                        autocomplete="tel"
                    >
                </div>

                <!-- Role -->
                <div class="form-group input-underline">
                    <select name="role" id="role">
                        <option value="user">User</option>
                        <option value="seller">Seller</option>
                    </select>
                </div>

                <!-- Register Button -->
                <button type="submit" name="register" class="btn-register" id="registerBtn">
                    <span class="btn-text">REGISTER</span>
                    <span class="spinner"></span>
                </button>

                <!-- Login Link -->
                <div class="login-link">
                    <p>Sudah punya akun? <a href="loginn.php">Masuk di sini</a></p>
                </div>

            </form>

        </div>
    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const registerForm = document.getElementById('registerForm');
        const registerBtn = document.getElementById('registerBtn');

        // Toggle Password Visibility (untuk password & confirm_password)
        document.querySelectorAll('.toggle-password').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const targetId = this.getAttribute('data-target');
                const input = document.getElementById(targetId);
                const icon = this.querySelector('i');

                const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
                input.setAttribute('type', type);

                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
            });
        });

        // Auto focus ke nama lengkap
        const namaInput = document.getElementById('nama_lengkap');
        if (namaInput) namaInput.focus();

        // Validasi dasar sebelum submit + tampilkan loading
        registerForm.addEventListener('submit', function(e) {
            const nama = document.getElementById('nama_lengkap').value.trim();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (!nama || !email || !password || !confirmPassword) {
                e.preventDefault();
                alert('Semua field wajib diisi!');
                return;
            }

            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Konfirmasi password tidak cocok!');
                return;
            }

            registerBtn.classList.add('loading');
            registerBtn.disabled = true;
        });
    });
</script>

</body>
</html>