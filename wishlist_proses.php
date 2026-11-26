<?php
session_start();
require_once __DIR__ . '/admin/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// Wishlist hanya untuk pelanggan yang sudah masuk
$pelangganId = $_SESSION['pelanggan_id'] ?? null;
if (!$pelangganId) {
    header("Location: login_pelanggan.php");
    exit;
}

$aksi = $_POST['aksi'] ?? '';
$id   = (int)($_POST['id'] ?? 0);

if ($aksi === 'tambah' && $id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT id FROM menu WHERE id = ? AND status = 'aktif'");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    $ada = mysqli_stmt_num_rows($stmt) > 0;
    mysqli_stmt_close($stmt);

    if ($ada) {
        $ins = mysqli_prepare($conn, "INSERT IGNORE INTO wishlist (pelanggan_id, menu_id) VALUES (?, ?)");
        mysqli_stmt_bind_param($ins, "ii", $pelangganId, $id);
        mysqli_stmt_execute($ins);
        mysqli_stmt_close($ins);
    }

    // Kembali ke halaman asal (Home, Paket, atau Favorit)
    $kembali = $_SERVER['HTTP_REFERER'] ?? 'index.php';
    header("Location: " . $kembali);
    exit;
}

if ($aksi === 'hapus' && $id > 0) {
    $del = mysqli_prepare($conn, "DELETE FROM wishlist WHERE pelanggan_id = ? AND menu_id = ?");
    mysqli_stmt_bind_param($del, "ii", $pelangganId, $id);
    mysqli_stmt_execute($del);
    mysqli_stmt_close($del);
}

header("Location: wishlist.php");
exit;