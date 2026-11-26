<?php
session_start();
header("Content-Type: application/json");
require_once __DIR__ . "/admin/database.php";
require_once __DIR__ . "/includes/promo.php";

const HARGA_NASI_TAMBAHAN = 5000;

$data = json_decode(file_get_contents("php://input"), true);

if (!$data || empty($data['pesanan']) || !is_array($data['pesanan'])) {
    echo json_encode(["status" => "error", "message" => "Data kosong"]);
    exit;
}

$nama    = trim($data['nama'] ?? '');
$hp      = trim($data['hp'] ?? '');
$alamat  = trim($data['alamat'] ?? '');
$metode  = trim($data['metode'] ?? '');
$nasi    = max(0, min(99, (int)($data['nasi'] ?? 0)));
$idKirim = (int)($data['wilayah'] ?? 0);
$jenis   = ($data['jenis'] ?? '') === 'makan_di_tempat' ? 'makan_di_tempat' : 'antar';
$dineIn  = ($jenis === 'makan_di_tempat');
$pesanan = $data['pesanan'];

if ($nama === '' || $hp === '' || $metode === '' || (!$dineIn && $alamat === '')) {
    echo json_encode(["status" => "error", "message" => "Data pemesan belum lengkap"]);
    exit;
}

if ($dineIn) {
    // Makan di tempat: tidak ada ongkir, alamat diisi penanda
    $ongkir = 0;
    $kirim  = null;
    $alamat = "Makan di tempat";
} else {
    // ===== Ongkir: dihitung dari database, hanya wilayah yang aktif =====
    $stmtKirim = mysqli_prepare($conn, "SELECT wilayah, biaya FROM pengiriman WHERE id = ? AND status = 'Aktif'");
    mysqli_stmt_bind_param($stmtKirim, "i", $idKirim);
    mysqli_stmt_execute($stmtKirim);
    $kirim = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtKirim));
    mysqli_stmt_close($stmtKirim);

    if (!$kirim) {
        echo json_encode(["status" => "error", "message" => "Pilih wilayah pengiriman yang valid"]);
        exit;
    }

    $ongkir = (int)$kirim['biaya'];
}

// ===== Harga menu: dihitung ulang dari database, termasuk promo =====
$persenDiskon = ambilPersenDiskon($conn);
$stmtMenu     = mysqli_prepare($conn, "SELECT id, nama_menu, harga, kategori, stok FROM menu WHERE id = ? AND status = 'aktif'");
$itemValid    = [];
$subtotalMenu = 0;

foreach ($pesanan as $item) {
    $idMenu = (int)($item['id'] ?? 0);
    $jumlah = max(1, min(99, (int)($item['jumlah'] ?? 1)));

    mysqli_stmt_bind_param($stmtMenu, "i", $idMenu);
    mysqli_stmt_execute($stmtMenu);
    $menu = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtMenu));

    if (!$menu) {
        mysqli_stmt_close($stmtMenu);
        echo json_encode(["status" => "error", "message" => "Ada menu yang tidak tersedia. Silakan periksa pesanan Anda."]);
        exit;
    }

    // Cek stok (NULL = tidak dibatasi)
    if ($menu['stok'] !== null && (int)$menu['stok'] < $jumlah) {
        mysqli_stmt_close($stmtMenu);
        echo json_encode(["status" => "error", "message" => "Stok " . $menu['nama_menu'] . " tinggal " . (int)$menu['stok'] . " porsi."]);
        exit;
    }

    $harga    = hargaSetelahPromo($menu['kategori'], (int)$menu['harga'], $persenDiskon);
    $subtotal = $harga * $jumlah;
    $subtotalMenu += $subtotal;

    $itemValid[] = [
        "menu_id"  => (int)$menu['id'],
        "nama"     => $menu['nama_menu'],
        "harga"    => $harga,
        "jumlah"   => $jumlah,
        "subtotal" => $subtotal
    ];
}
mysqli_stmt_close($stmtMenu);

if (count($itemValid) === 0) {
    echo json_encode(["status" => "error", "message" => "Pesanan kosong"]);
    exit;
}

// Nasi tambahan dan ongkir ikut dicatat sebagai baris agar riwayat dan admin lengkap
$subtotalNasi = $nasi * HARGA_NASI_TAMBAHAN;
$totalServer  = $subtotalMenu + $subtotalNasi + $ongkir;

$pelangganId = isset($_SESSION['pelanggan_id']) ? (int)$_SESSION['pelanggan_id'] : null;

mysqli_begin_transaction($conn);

try {
    $stmt = mysqli_prepare($conn,
        "INSERT INTO pesanan
         (nama_pelanggan, nomor_hp, alamat, total_harga, status, metode_pembayaran, pelanggan_id)
         VALUES (?, ?, ?, ?, 'Menunggu', ?, ?)"
    );
    mysqli_stmt_bind_param($stmt, "sssisi", $nama, $hp, $alamat, $totalServer, $metode, $pelangganId);
    mysqli_stmt_execute($stmt);
    $pesananId = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    $stmtDetail = mysqli_prepare($conn,
        "INSERT INTO detail_pesanan (pesanan_id, menu_id, nama_menu, harga, jumlah, subtotal)
         VALUES (?, ?, ?, ?, ?, ?)"
    );

    foreach ($itemValid as $it) {
        mysqli_stmt_bind_param($stmtDetail, "iisiii", $pesananId, $it['menu_id'], $it['nama'], $it['harga'], $it['jumlah'], $it['subtotal']);
        mysqli_stmt_execute($stmtDetail);
    }

    if ($nasi > 0) {
        $namaNasi = "Nasi tambahan";
        $hargaNasi = HARGA_NASI_TAMBAHAN;
        $tanpaMenu = null;
        mysqli_stmt_bind_param($stmtDetail, "iisiii", $pesananId, $tanpaMenu, $namaNasi, $hargaNasi, $nasi, $subtotalNasi);
        mysqli_stmt_execute($stmtDetail);
    }

    if (!$dineIn) {
        $namaOngkir   = "Ongkir (" . $kirim['wilayah'] . ")";
        $jumlahOngkir = 1;
        $tanpaMenu = null;
        mysqli_stmt_bind_param($stmtDetail, "iisiii", $pesananId, $tanpaMenu, $namaOngkir, $ongkir, $jumlahOngkir, $ongkir);
        mysqli_stmt_execute($stmtDetail);
    }

    mysqli_stmt_close($stmtDetail);

    // Kurangi stok menu yang dipesan
    $stmtStok = mysqli_prepare($conn, "UPDATE menu SET stok = stok - ? WHERE id = ? AND stok IS NOT NULL");
    foreach ($itemValid as $it) {
        mysqli_stmt_bind_param($stmtStok, "ii", $it['jumlah'], $it['menu_id']);
        mysqli_stmt_execute($stmtStok);
    }
    mysqli_stmt_close($stmtStok);

    mysqli_commit($conn);

    echo json_encode(["status" => "success", "message" => "Pesanan berhasil", "pesanan_id" => $pesananId, "total" => $totalServer]);
} catch (Throwable $e) {
    mysqli_rollback($conn);
    echo json_encode(["status" => "error", "message" => "Gagal menyimpan pesanan"]);
}
exit;