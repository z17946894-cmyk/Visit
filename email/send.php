<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Load autoload Composer (sesuaikan path jika struktur folder berbeda)
require __DIR__ . '/../vendor/autoload.php';

$mail = new PHPMailer(true);

try {
    // ==== KONFIGURASI SERVER SMTP ====
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';      // Ganti sesuai provider SMTP Anda
    $mail->SMTPAuth   = true;
    $mail->Username   = 'email_anda@gmail.com'; // Ganti dengan email pengirim
    $mail->Password   = 'app_password_anda';    // Gunakan App Password, bukan password akun biasa
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    // ==== PENERIMA ====
    $mail->setFrom('email_anda@gmail.com', 'VISIT Batam');
    $mail->addAddress($email); // variabel $email dikirim dari file yang meng-include send.php

    // ==== ISI EMAIL ====
    $mail->isHTML(true);
    $mail->Subject = $subject; // variabel $subject dikirim dari file yang meng-include send.php
    $mail->Body    = $message; // variabel $message dikirim dari file yang meng-include send.php

    $mail->send();
} catch (Exception $e) {
    // Jangan hentikan proses utama jika email gagal terkirim,
    // cukup catat error-nya saja
    error_log("Gagal kirim email ke {$email}: {$mail->ErrorInfo}");
}