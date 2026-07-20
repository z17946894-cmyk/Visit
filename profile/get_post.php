<?php
session_start();
include "../config/koneksi.php";

if(!isset($_SESSION['id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['id'];
$post_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($post_id > 0) {
    $query = mysqli_query($conn, "SELECT * FROM marketplace_posts WHERE id='$post_id' AND user_id='$user_id'");
    if($data = mysqli_fetch_assoc($query)) {
        echo json_encode([
            'success' => true,
            'id' => $data['id'],
            'judul' => $data['judul'],
            'deskripsi' => $data['deskripsi'],
            'harga' => $data['harga'],
            'kondisi' => $data['kondisi'],
            'kota' => $data['kota'],
            'kategori_id' => $data['kategori_id']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Postingan tidak ditemukan']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
}
?>