<?php
// Mencatat pengunjung: satu kali per sesi browser per hari,
// supaya refresh halaman tidak dihitung berulang.

function catatKunjungan($conn) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $hariIni = date('Y-m-d');
    if (($_SESSION['kunjungan_tgl'] ?? '') === $hariIni) {
        return;
    }

    $halaman = basename($_SERVER['PHP_SELF'] ?? 'index.php');
    $stmt = mysqli_prepare($conn, "INSERT INTO kunjungan (halaman) VALUES (?)");
    mysqli_stmt_bind_param($stmt, "s", $halaman);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $_SESSION['kunjungan_tgl'] = $hariIni;
}