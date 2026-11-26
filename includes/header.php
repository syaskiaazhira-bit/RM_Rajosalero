<?php
// Mulai session bila belum aktif, supaya navbar tahu status login
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../admin/database.php';
require_once __DIR__ . '/pengaturan.php';

$set = ambilPengaturan($conn);

require_once __DIR__ . '/kunjungan.php';
catatKunjungan($conn);

if (!isset($judul)) {
    $judul = $set['nama_toko'];
}

$sudahLogin = isset($_SESSION['pelanggan_id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($judul) ?> | <?= htmlspecialchars($set['nama_toko']) ?></title>
    <?php if (!empty($set['favicon'])): ?>
        <link rel="icon" href="<?= htmlspecialchars($set['favicon']) ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="halaman.css">
</head>
<body>

    <nav class="navbar">
        <a href="index.php" class="logo">
            <?php if (!empty($set['logo'])): ?>
                <img src="<?= htmlspecialchars($set['logo']) ?>" alt="<?= htmlspecialchars($set['nama_toko']) ?>" style="height:44px;">
            <?php else: ?>
                <?= htmlspecialchars($set['nama_toko']) ?>
            <?php endif; ?>
        </a>
        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="index.php#kategori">Menu</a>
            <a href="index.php#pesanan">Pesanan</a>
            <a href="wishlist.php">Wishlist</a>
            <a href="lacak.php">Lacak</a>
            <?php if ($sudahLogin): ?>
                <a href="riwayat.php">Riwayat</a>
                <a href="akun.php">Akun</a>
                <a href="logout_pelanggan.php">Keluar</a>
            <?php else: ?>
                <a href="login_pelanggan.php">Masuk</a>
            <?php endif; ?>
            <a href="tentang.php">Tentang</a>
            <a href="kontak.php">Kontak</a>
        </div>
    </nav>

    <main class="halaman-wrapper">