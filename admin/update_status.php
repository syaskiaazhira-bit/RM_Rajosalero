<?php

session_start();

require_once "database.php";
require_once __DIR__ . '/../includes/operasional.php';

if (!isset($_POST['id']) || !isset($_POST['status'])) {
    die("Data tidak lengkap");
}

$id     = (int)$_POST['id'];
$status = $_POST['status'];

$valid = ['Menunggu', 'Diproses', 'Selesai', 'Dibatalkan'];
if (!in_array($status, $valid, true)) {
    die("Status tidak valid");
}

mysqli_begin_transaction($conn);

try {
    ubahStatusPesanan($conn, $id, $status);
    mysqli_commit($conn);
    echo "Berhasil update";
    header("refresh:1;url=pesanan.php");
} catch (Throwable $e) {
    mysqli_rollback($conn);
    echo "Gagal : " . $e->getMessage();
}