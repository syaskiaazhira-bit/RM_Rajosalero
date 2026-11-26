<?php
// Memproses form kontak dan menyimpannya ke tabel pesan_kontak.

require_once __DIR__ . '/admin/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: kontak.php");
    exit;
}

$nama  = trim($_POST['nama'] ?? '');
$email = trim($_POST['email'] ?? '');
$pesan = trim($_POST['pesan'] ?? '');

if ($nama === '' || $email === '' || $pesan === '') {
    header("Location: kontak.php?status=kosong");
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: kontak.php?status=kosong");
    exit;
}

// Prepared statement agar aman dari SQL injection
$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO pesan_kontak (nama, email, pesan) VALUES (?, ?, ?)"
);

mysqli_stmt_bind_param($stmt, "sss", $nama, $email, $pesan);

if (mysqli_stmt_execute($stmt)) {
    header("Location: kontak.php?status=sukses");
} else {
    header("Location: kontak.php?status=error");
}

mysqli_stmt_close($stmt);
exit;