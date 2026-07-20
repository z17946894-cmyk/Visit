<?php
session_start();

require_once "../config/koneksi.php";
require_once "../config/google-config.php";

if (!isset($_GET['code'])) {
    die("Login gagal.");
}

$token = $client->fetchAccessTokenWithAuthCode($_GET['code']);

if (isset($token['error'])) {
    die("Token Error");
}

$client->setAccessToken($token);

$service = new Google\Service\Oauth2($client);
$googleUser = $service->userinfo->get();

$google_id = $googleUser->id;
$nama      = $googleUser->name;
$email     = $googleUser->email;
$foto      = $googleUser->picture;

/*
|--------------------------------------------------------------------------
| Cek apakah email sudah ada
|--------------------------------------------------------------------------
*/

$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email=? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if(mysqli_num_rows($result) > 0){

    $user = mysqli_fetch_assoc($result);

    /*
    Jika akun lokal belum memiliki Google ID,
    cukup simpan Google ID saja.
    Jangan ubah login_provider.
    */

    if(empty($user['google_id'])){

        $update = mysqli_prepare(
            $conn,
            "UPDATE users SET google_id=? WHERE id=?"
        );

        mysqli_stmt_bind_param(
            $update,
            "si",
            $google_id,
            $user['id']
        );

        mysqli_stmt_execute($update);

        mysqli_stmt_close($update);
    }

}else{

    /*
    |--------------------------------------------------------------------------
    | Buat akun baru Google
    |--------------------------------------------------------------------------
    */

    /*
    Password acak.
    Pengguna Google tidak akan mengetahui password ini.
    */

    $password = password_hash(
        bin2hex(random_bytes(16)),
        PASSWORD_DEFAULT
    );

    $provider = "google";
    $role     = "user";
    $status   = "aktif";
    $verified = 1;

    $insert = mysqli_prepare(
        $conn,
        "INSERT INTO users
        (
            nama_lengkap,
            email,
            google_id,
            password,
            login_provider,
            role,
            status,
            email_verified,
            foto
        )
        VALUES
        (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $insert,
        "sssssssis",
        $nama,
        $email,
        $google_id,
        $password,
        $provider,
        $role,
        $status,
        $verified,
        $foto
    );

    mysqli_stmt_execute($insert);

    $id = mysqli_insert_id($conn);

    mysqli_stmt_close($insert);

    $ambil = mysqli_prepare(
        $conn,
        "SELECT * FROM users WHERE id=?"
    );

    mysqli_stmt_bind_param($ambil, "i", $id);

    mysqli_stmt_execute($ambil);

    $hasil = mysqli_stmt_get_result($ambil);

    $user = mysqli_fetch_assoc($hasil);

    mysqli_stmt_close($ambil);
}

/*
|--------------------------------------------------------------------------
| Login
|--------------------------------------------------------------------------
*/

session_regenerate_id(true);

$_SESSION['id']   = $user['id'];
$_SESSION['nama'] = $user['nama_lengkap'];
$_SESSION['role'] = $user['role'];

if($user['role'] == "admin"){

    header("Location: ../admin/dashboard.php");

}else{

    $_SESSION['new_login'] = true;

    header("Location: ../index.php");

}

exit;