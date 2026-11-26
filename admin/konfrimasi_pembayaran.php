<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'database.php';
require_once __DIR__ . '/../includes/operasional.php';

$id = (int)($_GET['id'] ?? 0);

mysqli_begin_transaction($conn);
try {
    ubahStatusPesanan($conn, $id, 'Selesai');
    mysqli_commit($conn);
} catch (Throwable $e) {
    mysqli_rollback($conn);
}

header("Location: pembayaran.php");
exit;