<?php
include "config/koneksi.php";

// Cek koneksi
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Update password untuk semua user dengan login_provider = 'local'
$query = "SELECT id, password, email FROM users WHERE login_provider = 'local'";
$result = mysqli_query($conn, $query);

if ($result) {
    $updated = 0;
    $skipped = 0;
    
    while ($row = mysqli_fetch_assoc($result)) {
        // Cek apakah password sudah menggunakan hash baru atau masih MD5
        // MD5 hash selalu 32 karakter dan hanya terdiri dari hexadesimal
        $is_md5 = (strlen($row['password']) === 32 && ctype_xdigit($row['password']));
        
        if ($is_md5) {
            // Asumsi password MD5 adalah '123'
            // Anda bisa mengganti dengan password default lain
            $new_password = '123';
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            
            $update = "UPDATE users SET password = '$new_hash' WHERE id = " . $row['id'];
            if (mysqli_query($conn, $update)) {
                $updated++;
                echo "Berhasil update password untuk: " . $row['email'] . "<br>";
            } else {
                echo "Gagal update password untuk: " . $row['email'] . " - Error: " . mysqli_error($conn) . "<br>";
            }
        } else {
            $skipped++;
            echo "Lewati: " . $row['email'] . " (password sudah menggunakan hash baru)<br>";
        }
    }
    
    echo "<br><strong>Ringkasan:</strong><br>";
    echo "Total user diupdate: $updated<br>";
    echo "Total user dilewati: $skipped<br>";
    
} else {
    echo "Error query: " . mysqli_error($conn);
}

mysqli_close($conn);
?>