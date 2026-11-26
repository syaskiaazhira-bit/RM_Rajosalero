<?php
// =====================================================================
// OTOMATISASI STOK & KEUANGAN
// Aturan:
// - Stok berkurang saat pesanan dibuat, dan kembali saat pesanan dibatalkan.
// - Pemasukan tercatat di keuangan saat pesanan Selesai (ongkir tidak dihitung,
//   karena dibayarkan ke layanan kurir).
// =====================================================================

function ambilItemMenuPesanan($conn, $pesananId) {
    $stmt = mysqli_prepare($conn, "SELECT menu_id, jumlah FROM detail_pesanan WHERE pesanan_id = ? AND menu_id IS NOT NULL");
    mysqli_stmt_bind_param($stmt, "i", $pesananId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $items = [];
    while ($r = mysqli_fetch_assoc($res)) {
        $items[] = $r;
    }
    mysqli_stmt_close($stmt);
    return $items;
}

function ubahStokPesanan($conn, $pesananId, $arah) {
    // $arah: -1 untuk mengurangi, +1 untuk mengembalikan
    $stmt = mysqli_prepare($conn, "UPDATE menu SET stok = stok + ? WHERE id = ? AND stok IS NOT NULL");
    foreach (ambilItemMenuPesanan($conn, $pesananId) as $it) {
        $selisih = $arah * (int)$it['jumlah'];
        $idMenu  = (int)$it['menu_id'];
        mysqli_stmt_bind_param($stmt, "ii", $selisih, $idMenu);
        mysqli_stmt_execute($stmt);
    }
    mysqli_stmt_close($stmt);
}

function catatPemasukanPesanan($conn, $pesananId) {
    $keterangan = "Pesanan #" . $pesananId;

    // Jangan dicatat dua kali
    $cek = mysqli_prepare($conn, "SELECT id FROM keuangan WHERE kategori = 'Penjualan' AND keterangan = ?");
    mysqli_stmt_bind_param($cek, "s", $keterangan);
    mysqli_stmt_execute($cek);
    mysqli_stmt_store_result($cek);
    $sudahAda = mysqli_stmt_num_rows($cek) > 0;
    mysqli_stmt_close($cek);
    if ($sudahAda) return;

    $sum = mysqli_prepare($conn,
        "SELECT COALESCE(SUM(subtotal), 0) AS total FROM detail_pesanan
         WHERE pesanan_id = ? AND nama_menu NOT LIKE 'Ongkir%'"
    );
    mysqli_stmt_bind_param($sum, "i", $pesananId);
    mysqli_stmt_execute($sum);
    $total = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($sum))['total'];
    mysqli_stmt_close($sum);

    if ($total <= 0) return;

    $ins = mysqli_prepare($conn,
        "INSERT INTO keuangan (jenis, kategori, keterangan, jumlah, tanggal)
         VALUES ('Masuk', 'Penjualan', ?, ?, NOW())"
    );
    mysqli_stmt_bind_param($ins, "si", $keterangan, $total);
    mysqli_stmt_execute($ins);
    mysqli_stmt_close($ins);
}

function hapusPemasukanPesanan($conn, $pesananId) {
    $keterangan = "Pesanan #" . $pesananId;
    $del = mysqli_prepare($conn, "DELETE FROM keuangan WHERE kategori = 'Penjualan' AND keterangan = ?");
    mysqli_stmt_bind_param($del, "s", $keterangan);
    mysqli_stmt_execute($del);
    mysqli_stmt_close($del);
}

// Titik masuk tunggal untuk mengubah status pesanan
function ubahStatusPesanan($conn, $pesananId, $statusBaru) {
    $stmt = mysqli_prepare($conn, "SELECT status FROM pesanan WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $pesananId);
    mysqli_stmt_execute($stmt);
    $pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$pesanan) return false;

    $statusLama = $pesanan['status'];
    if ($statusLama === $statusBaru) return true;

    $batalLama = $statusLama === 'Dibatalkan';
    $batalBaru = $statusBaru === 'Dibatalkan';

    // Stok: kembali saat dibatalkan, diambil lagi jika dibatalkan dibatalkan
    if (!$batalLama && $batalBaru) ubahStokPesanan($conn, $pesananId, +1);
    if ($batalLama && !$batalBaru) ubahStokPesanan($conn, $pesananId, -1);

    // Keuangan: dicatat saat Selesai, dihapus jika bukan Selesai lagi
    if ($statusLama !== 'Selesai' && $statusBaru === 'Selesai') catatPemasukanPesanan($conn, $pesananId);
    if ($statusLama === 'Selesai' && $statusBaru !== 'Selesai') hapusPemasukanPesanan($conn, $pesananId);

    $upd = mysqli_prepare($conn, "UPDATE pesanan SET status = ? WHERE id = ?");
    mysqli_stmt_bind_param($upd, "si", $statusBaru, $pesananId);
    mysqli_stmt_execute($upd);
    mysqli_stmt_close($upd);

    return true;
}