<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'database.php';

$admin_username = $_SESSION['admin_username'] ?? 'Admin';
$pesan = "";
$jenisPesan = "sukses";

$statusValid = ['Diajukan', 'Disetujui', 'Ditolak', 'Selesai'];

// =======================
// UPDATE STATUS
// =======================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $catatan = trim($_POST['catatan_admin'] ?? '');

    if ($id > 0 && in_array($status, $statusValid)) {
        $stmt = mysqli_prepare($conn, "UPDATE pengembalian SET status = ?, catatan_admin = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssi", $status, $catatan, $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        header("Location: pengembalian.php?status=simpan");
        exit;
    }
}

if (isset($_GET['status']) && $_GET['status'] === 'simpan') {
    $pesan = "Status pengajuan berhasil diperbarui.";
}

$daftar = mysqli_query($conn,
    "SELECT g.*, p.nama_pelanggan, p.nomor_hp, p.total_harga
     FROM pengembalian g
     JOIN pesanan p ON p.id = g.pesanan_id
     ORDER BY FIELD(g.status, 'Diajukan', 'Disetujui', 'Selesai', 'Ditolak'), g.created_at DESC"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengembalian | RM Rajo Salero</title>
    <link rel="stylesheet" href="dashboard.css">
    <style>
        .kotak-pesan { padding: 14px 18px; border-radius: 10px; margin: 0 0 20px; }
        .kotak-pesan.sukses { background: #e6f4ea; color: #1e6b34; }
        .kartu-admin { background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 4px 14px rgba(0,0,0,.06); margin-bottom: 24px; }
        table.tabel-admin { width: 100%; border-collapse: collapse; }
        table.tabel-admin th, table.tabel-admin td { text-align: left; padding: 12px 10px; border-bottom: 1px solid #eee2d7; vertical-align: top; }
        table.tabel-admin th { color: #806b5d; font-size: .8rem; text-transform: uppercase; letter-spacing: .03em; }
        .form-status select, .form-status input { width: 100%; padding: 8px 10px; border: 1px solid #d8c9bc; border-radius: 8px; font-family: inherit; margin-bottom: 6px; box-sizing: border-box; }
        .btn-admin { padding: 8px 14px; background: #7d1f1b; color: #fff; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .btn-admin:hover { background: #9d2824; }
        .badge { padding: 4px 10px; border-radius: 20px; font-size: .8rem; font-weight: 600; display: inline-block; }
        .badge-diajukan { background: #fff3d6; color: #8a6100; }
        .badge-disetujui { background: #dbeafe; color: #1e4f8a; }
        .badge-selesai { background: #e6f4ea; color: #1e6b34; }
        .badge-ditolak { background: #fbe7e6; color: #9d2824; }
        .teks-kecil { color: #806b5d; font-size: .85rem; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">

    <header class="topbar">
        <div>
            <p class="breadcrumb">Admin / Pengembalian</p>
            <h1>Pengembalian & Penukaran</h1>
            <p class="welcome">Setujui, tolak, atau selesaikan pengajuan dari pelanggan.</p>
        </div>
    </header>

    <?php if ($pesan !== ""): ?>
        <div class="kotak-pesan sukses"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <section class="kartu-admin">
        <table class="tabel-admin">
            <thead>
                <tr>
                    <th>Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Jenis & Alasan</th>
                    <th>Status</th>
                    <th>Tindakan</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($daftar && mysqli_num_rows($daftar) > 0): ?>
                    <?php while ($g = mysqli_fetch_assoc($daftar)): ?>
                        <tr>
                            <td>
                                <strong>#<?= (int)$g['pesanan_id'] ?></strong><br>
                                <span class="teks-kecil">Rp <?= number_format($g['total_harga'], 0, ',', '.') ?></span>
                            </td>
                            <td>
                                <?= htmlspecialchars($g['nama_pelanggan']) ?><br>
                                <span class="teks-kecil"><?= htmlspecialchars($g['nomor_hp']) ?></span>
                            </td>
                            <td>
                                <strong><?= $g['jenis'] === 'penukaran' ? 'Penukaran' : 'Pengembalian' ?></strong><br>
                                <span class="teks-kecil"><?= htmlspecialchars($g['alasan']) ?></span>
                                <br><span class="teks-kecil"><?= date('d M Y', strtotime($g['created_at'])) ?></span>
                            </td>
                            <td>
                                <span class="badge badge-<?= strtolower($g['status']) ?>"><?= htmlspecialchars($g['status']) ?></span>
                            </td>
                            <td>
                                <form method="POST" action="pengembalian.php" class="form-status">
                                    <input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
                                    <select name="status">
                                        <?php foreach ($statusValid as $s): ?>
                                            <option value="<?= $s ?>" <?= $g['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="text" name="catatan_admin" maxlength="300" placeholder="Catatan untuk pelanggan"
                                           value="<?= htmlspecialchars($g['catatan_admin'] ?? '') ?>">
                                    <button type="submit" class="btn-admin">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5">Belum ada pengajuan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>

</main>

</body>
</html>