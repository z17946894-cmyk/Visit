<?php
session_start();
include "../config/koneksi.php";

if(!isset($_SESSION['id'])) {
    header("Location: ../loginn.php");
    exit();
}

if($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($id > 0) {
    // Ambil nama gambar untuk dihapus
    $img_query = mysqli_query($conn, "SELECT gambar FROM business_directory WHERE id = $id");
    $img_data = mysqli_fetch_assoc($img_query);
    
    if($img_data && !empty($img_data['gambar'])) {
        $file_path = "../uploads/business/" . $img_data['gambar'];
        if(file_exists($file_path)) {
            unlink($file_path);
        }
    }
    
    mysqli_query($conn, "DELETE FROM business_directory WHERE id = '$id'");
}

header("Location: business.php");
exit();
?>