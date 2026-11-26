<?php

$isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1']);

if ($isLocal) {
    // Pengaturan untuk XAMPP di laptop
    $host = "localhost";
    $user = "root";
    $password = "";
    $database = "rm_rajosalero";
} else {
    // Pengaturan untuk InfinityFree (online)
    $host = "sql313.infinityfree.com";
    $user = "if0_43538993";
    $password = "ISI_PASSWORD_DI_SINI";
    $database = "if0_43538993_rajosalero";
}


$conn = new mysqli(
    $host,
    $user,
    $password,
    $database
);


if ($conn->connect_error) {

    header("Content-Type: application/json");

    echo json_encode([
        "status"=>"error",
        "message"=>"Database gagal terkoneksi"
    ]);

    exit;

}


$conn->set_charset("utf8mb4");

require_once __DIR__ . '/hak_akses.php';

?>