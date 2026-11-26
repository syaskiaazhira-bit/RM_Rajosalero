<?php
require_once __DIR__ . '/admin/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: testimoni.php");
    exit;
}

$nama   = trim($_POST['nama'] ?? '');
$isi    = trim($_POST['isi'] ?? '');
$rating = (int)($_POST['rating'] ?? 0);

if ($nama === '' || $isi === '' || $rating < 1 || $rating > 5) {
    header("Location: testimoni.php?status=kosong");
    exit;
}

// Testimoni baru selalu berstatus 'menunggu' sampai disetujui admin
$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO testimoni (nama, isi, rating, status) VALUES (?, ?, ?, 'menunggu')"
);
mysqli_stmt_bind_param($stmt, "ssi", $nama, $isi, $rating);

if (mysqli_stmt_execute($stmt)) {
    header("Location: testimoni.php?status=sukses");
} else {
    header("Location: testimoni.php?status=error");
}

mysqli_stmt_close($stmt);
exit;