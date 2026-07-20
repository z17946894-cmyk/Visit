<?php
session_start();
include "config/koneksi.php";

$error_message = '';

if (isset($_POST['login'])) {

    // Ambil data dari form
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error_message = "Email dan password wajib diisi!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Format email tidak valid!";
    } else {

        // Ambil data user berdasarkan email (prepared statement -> mencegah SQL Injection)
        // Menggunakan bind_result + store_result, sama seperti gaya di registerr.php
        $stmt = mysqli_prepare($conn, "SELECT id, nama_lengkap, email, password, role, status FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        mysqli_stmt_bind_result($stmt, $db_id, $db_nama_lengkap, $db_email, $db_password, $db_role, $db_status);

        if (mysqli_stmt_num_rows($stmt) === 0) {
            $error_message = "Email atau password salah!";
            mysqli_stmt_close($stmt);
        } else {
            mysqli_stmt_fetch($stmt);
            mysqli_stmt_close($stmt);

            if ($db_status !== 'aktif') {
                $error_message = "Akun Anda belum aktif atau telah dinonaktifkan!";
            } elseif (!password_verify($password, $db_password)) {
                $error_message = "Email atau password salah!";
            } else {

                // ============================================================
                // LOGIN BERHASIL
                // ============================================================
                // PENTING: Regenerate session ID setelah login berhasil.
                // Ini mencegah session lama (misalnya dari akun sebelumnya
                // yang sesinya belum benar-benar tergantikan) terpakai lagi
                // oleh user yang baru login. true = hapus file session lama.
                session_regenerate_id(true);

                // Kosongkan dulu supaya tidak ada sisa data dari session
                // sebelumnya yang tidak sengaja ikut terbawa
                $_SESSION = [];

                // Simpan session user yang baru login
                // PENTING: gunakan 'id' (bukan 'user_id') agar konsisten dengan header.php
                // 'nama' dipakai (bukan hanya 'nama_lengkap') agar konsisten dengan
                // chat.php dan halaman lain yang membaca $_SESSION['nama']
                $_SESSION['id']           = $db_id;
                $_SESSION['nama']         = $db_nama_lengkap;
                $_SESSION['nama_lengkap'] = $db_nama_lengkap;
                $_SESSION['email']        = $db_email;
                $_SESSION['role']         = $db_role;

                // Redirect sesuai role
                if ($db_role === 'admin') {
                    header("Location: admin/dashboard.php");
                    exit();
                } else {
                    // role 'user' maupun 'seller' diarahkan ke index.php
                    header("Location: index.php");
                    exit();
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk VISIT</title>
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

    .input-underline input {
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

    .input-underline input::placeholder {
        color: #9aa3ab;
        font-weight: 400;
    }

    .input-underline input:focus {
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

    .form-options {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin: 4px 0 18px;
        font-size: 12.5px;
    }

    .form-options .remember-me {
        display: flex;
        align-items: center;
        gap: 6px;
        color: #5c6773;
    }

    .form-options .remember-me input {
        accent-color: #0d2b4e;
    }

    .form-options a {
        color: #1e56a0;
        font-weight: 600;
        text-decoration: none;
    }

    .form-options a:hover {
        text-decoration: underline;
    }

    .btn-login {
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

    .btn-login:hover {
        background: #123b68;
        transform: translateY(-1px);
        box-shadow: 0 14px 28px rgba(13, 43, 78, 0.35);
    }

    .btn-login:active {
        transform: translateY(0);
    }

    .btn-login:disabled {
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

    .btn-login.loading .btn-text {
        display: none;
    }

    .btn-login.loading .spinner {
        display: block;
    }

    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }

    /* ===== Divider "atau" ===== */
    .divider {
        display: flex;
        align-items: center;
        text-align: center;
        margin: 4px 0 14px;
        color: #9aa3ab;
        font-size: 12px;
    }

    .divider::before,
    .divider::after {
        content: '';
        flex: 1;
        border-bottom: 1px solid #e3e6ea;
    }

    .divider span {
        padding: 0 12px;
    }

    /* ===== Tombol Google Login ===== */
    .btn-google {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        padding: 11px;
        background: #ffffff;
        color: #3c4043;
        border: 1.5px solid #d7dbe0;
        border-radius: 30px;
        font-size: 14px;
        font-weight: 600;
        font-family: 'Inter', sans-serif;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.25s ease;
        margin-bottom: 16px;
    }

    .btn-google:hover {
        background: #f7f8f9;
        border-color: #c3c8cf;
        color: #0d1b2a;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(0,0,0,0.08);
    }

    .btn-google:active {
        transform: translateY(0);
    }

    .google-icon {
        display: inline-flex;
        width: 18px;
        height: 18px;
        flex-shrink: 0;
    }

    .google-icon svg {
        width: 100%;
        height: 100%;
    }

    .register-link {
        text-align: center;
    }

    .register-link p {
        color: #5c6773;
        font-size: 13px;
    }

    .register-link a {
        color: #1e56a0;
        font-weight: 700;
        text-decoration: none;
    }

    .register-link a:hover {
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
            <span class="welcome-text">Welcome Back</span>
            <span class="welcome-sub">Masuk ke akun Anda dan lanjutkan jelajahi destinasi terbaik di Batam bersama kami.</span>
        </div>
    </div>

    <!-- Panel Form -->
    <div class="form-panel">
        <div class="form-inner">

            <div class="form-logo">
                <img src="images/logo2..png" alt="Logo VISIT">
            </div>
            <h1 class="form-title">Masuk</h1>
            <p class="form-subtitle">Masukkan email dan password Anda untuk masuk</p>

            <form method="POST" id="loginForm">

                <input type="hidden" name="login" value="1">

                <!-- Error Message -->
                <?php if ($error_message): ?>
                <div class="error-message" id="errorMessage">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error_message); ?></span>
                </div>
                <?php endif; ?>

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
                        autocomplete="current-password"
                    >
                    <button type="button" class="toggle-password" data-target="password" aria-label="Toggle password visibility">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>

                <!-- Ingat Saya & Lupa Password -->
                <div class="form-options">
                    <label class="remember-me">
                        <input type="checkbox" name="remember" id="remember">
                        Ingat saya
                    </label>
                    <a href="lupa_password.php">Lupa password?</a>
                </div>

                <!-- Login Button -->
                <button type="submit" name="login" class="btn-login" id="loginBtn">
                    <span class="btn-text">MASUK</span>
                    <span class="spinner"></span>
                </button>

                <!-- Divider -->
                <div class="divider">
                    <span>atau</span>
                </div>

                <!-- Google Login -->
                <a href="auth/google_login.php" class="btn-google">
                    <span class="google-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48">
                            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                            <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                            <path fill="none" d="M0 0h48v48H0z"/>
                        </svg>
                    </span>
                    Login Dengan Google
                </a>

                <!-- Register Link -->
                <div class="register-link">
                    <p>Belum punya akun? <a href="registerr.php">Daftar di sini</a></p>
                </div>

            </form>

        </div>
    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const loginForm = document.getElementById('loginForm');
        const loginBtn  = document.getElementById('loginBtn');

        // Toggle Password Visibility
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

        // Auto focus ke email
        const emailInput = document.getElementById('email');
        if (emailInput) emailInput.focus();

        // Validasi dasar sebelum submit + tampilkan loading
        loginForm.addEventListener('submit', function(e) {
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;

            if (!email || !password) {
                e.preventDefault();
                alert('Email dan password wajib diisi!');
                return;
            }

            loginBtn.classList.add('loading');
            loginBtn.disabled = true;
        });
    });
</script>

</body>
</html>