<?php
// =====================================================================
// AKSES ADMIN
// Satu sumber aturan: dipakai penjaga halaman DAN sidebar.
// Peran: admin (akses penuh), staf, kasir.
// Untuk menambah halaman baru, cukup tambahkan namanya di daftar larangan.
// =====================================================================

if (!function_exists('aturanLarangan')) {
    function aturanLarangan() {
        return [
            'admin' => [],   // Admin: akses penuh (termasuk Pengguna)

            'staf' => [
                'keuangan', 'edit_keuangan', 'tambah_keuangan', 'hapus_keuangan',
                'laporan', 'cetak_laporan', 'analitik', 'pembayaran',
                'sdm', 'edit_karyawan', 'tambah_karyawan', 'hapus_karyawan',
                'crm', 'crm_detail', 'pengembalian', 'pengaturan', 'pengguna',
                'kategori', 'promo', 'testimoni', 'blog', 'pengiriman', 'profil_admin'
            ],

            'kasir' => [
                'produk', 'tambah_produk', 'edit_produk', 'hapus_produk',
                'bahan_baku', 'edit_bahan', 'tambah_bahan', 'hapus_bahan',
                'stok_masuk', 'riwayat_stok', 'stok_menu', 'proses_stok_masuk', 'simpan_bahan', 'update_bahan',
                'kategori', 'promo', 'keuangan', 'edit_keuangan', 'tambah_keuangan', 'hapus_keuangan',
                'laporan', 'cetak_laporan', 'analitik', 'sdm', 'edit_karyawan', 'tambah_karyawan', 'hapus_karyawan',
                'crm', 'crm_detail', 'pengembalian', 'pengaturan', 'pengguna',
                'pengiriman', 'testimoni', 'blog'
            ]
        ];
    }

    // Apakah peran yang sedang login boleh membuka halaman ini?
    function bisaAkses($halaman) {
        $halaman = basename($halaman, '.php');
        $peran = $_SESSION['admin_role'] ?? 'kasir';
        $aturan = aturanLarangan();

        if (!isset($aturan[$peran])) {
            return false;
        }
        return !in_array($halaman, $aturan[$peran], true);
    }
}

// Penjaga hanya untuk halaman di folder admin.
// Halaman pelanggan (index.php, dll.) juga memanggil database.php, jadi harus dilewati.
$pathScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
if (strpos($pathScript, '/admin/') === false) {
    return;
}

// Penjaga otomatis: hanya berjalan saat dimuat dari database.php
$halamanSaatIni = basename($_SERVER['SCRIPT_NAME'] ?? '', '.php');
$halamanPublik  = ['login', 'login_process', 'logout'];

if (in_array($halamanSaatIni, $halamanPublik, true)) {
    return;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Halaman admin memanggil session_start() lagi; abaikan notifikasinya
error_reporting(E_ALL & ~E_NOTICE);

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

if (!bisaAkses($halamanSaatIni)) {
    http_response_code(403);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Akses Ditolak</title>
    <style>body{font-family:Arial,sans-serif;background:#f8f1e7;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;}
    .kotak{background:#fff;padding:40px;border-radius:14px;text-align:center;box-shadow:0 4px 14px rgba(0,0,0,.08);max-width:420px;}
    h1{color:#7d1f1b;margin-top:0;} a{color:#7d1f1b;font-weight:bold;}</style></head>
    <body><div class="kotak"><h1>Akses Ditolak</h1>
    <p>Akun Anda tidak memiliki izin untuk membuka halaman ini.</p>
    <p><a href="dashboard.php">Kembali ke Dashboard</a></p></div></body></html>';
    exit;
}