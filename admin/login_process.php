<?php
session_start();
require_once 'database.php';

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

$stmt = mysqli_prepare($conn, "SELECT id, nama, username, password, peran, aktif FROM admin WHERE username = ?");
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if ($user && (int)$user['aktif'] === 1 && password_verify($password, $user['password'])) {
    session_regenerate_id(true);
    $_SESSION['admin_id']       = (int)$user['id'];
    $_SESSION['admin_username'] = $user['username'];
    $_SESSION['admin_nama']     = $user['nama'];
    $_SESSION['admin_name']     = $user['nama'];
    $_SESSION['admin_role']     = $user['peran'];

    header("Location: dashboard.php");
    exit;
}

header("Location: login.php?error=1");
exit;