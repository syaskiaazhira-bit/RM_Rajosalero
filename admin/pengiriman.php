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

// =======================
// HAPUS
// =======================
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $stmt = mysqli_prepare($conn, "DELETE FROM pengiriman WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: pengiriman.php?status=hapus");
    exit;
}

// =======================
// SIMPAN (TAMBAH / EDIT)
// =======================
$form = ['id' => 0, 'wilayah' => '', 'biaya' => 0, 'status' => 'Aktif'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['id']      = (int)($_POST['id'] ?? 0);
    $form['wilayah'] = trim($_POST['wilayah'] ?? '');
    $form['biaya']   = max(0, (int)($_POST['biaya'] ?? 0));
    $form['status']  = ($_POST['status'] ?? '') === 'Tidak Aktif' ? 'Tidak Aktif' : 'Aktif';

    if ($form['wilayah'] === '') {
        $pesan = "Nama wilayah tidak boleh kosong.";
        $jenisPesan = "error";
    } else {
        if ($form['id'] > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE pengiriman SET wilayah = ?, biaya = ?, status = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "sisi", $form['wilayah'], $form['biaya'], $form['status'], $form['id']);
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO pengiriman (wilayah, biaya, status) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sis", $form['wilayah'], $form['biaya'], $form['status']);
        }
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        header("Location: pengiriman.php?status=simpan");
        exit;
    }
}

// Isi form untuk mode edit
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $idEdit = (int)$_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM pengiriman WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $idEdit);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($row) {
        $form = ['id' => (int)$row['id'], 'wilayah' => $row['wilayah'], 'biaya' => (int)$row['biaya'], 'status' => $row['status']];
    }
}

// Pesan dari redirect
if (isset($_GET['status'])) {
    $pesanRedirect = [
        'simpan' => "Data pengiriman berhasil disimpan.",
        'hapus'  => "Data pengiriman berhasil dihapus."
    ];
    $pesan = $pesanRedirect[$_GET['status']] ?? "";
    $jenisPesan = "sukses";
}

$daftar = mysqli_query($conn, "SELECT * FROM pengiriman ORDER BY status ASC, wilayah ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengiriman | RM Rajo Salero</title>
    <link rel="stylesheet" href="dashboard.css">
    <style>
        .kotak-pesan { padding: 14px 18px; border-radius: 10px; margin: 0 0 20px; }
        .kotak-pesan.sukses { background: #e6f4ea; color: #1e6b34; }
        .kotak-pesan.error  { background: #fbe7e6; color: #9d2824; }
        .kartu-admin { background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 4px 14px rgba(0,0,0,.06); margin-bottom: 24px; }
        .form-grid { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 14px; align-items: end; }
        .form-grid label { display: block; font-weight: 600; margin-bottom: 6px; font-size: .9rem; }
        .form-grid input, .form-grid select { width: 100%; padding: 10px 12px; border: 1px solid #d8c9bc; border-radius: 8px; font-family: inherit; }
        .btn-admin { padding: 11px 20px; background: #7d1f1b; color: #fff; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .btn-admin:hover { background: #9d2824; }
        .btn-batal { display: inline-block; margin-left: 8px; color: #7d1f1b; font-weight: 600; text-decoration: none; }
        table.tabel-admin { width: 100%; border-collapse: collapse; }
        table.tabel-admin th, table.tabel-admin td { text-align: left; padding: 12px 10px; border-bottom: 1px solid #eee2d7; }
        table.tabel-admin th { color: #806b5d; font-size: .85rem; text-transform: uppercase; letter-spacing: .03em; }
        .badge-aktif { background: #e6f4ea; color: #1e6b34; padding: 4px 10px; border-radius: 20px; font-size: .8rem; font-weight: 600; }
        .badge-nonaktif { background: #eee; color: #666; padding: 4px 10px; border-radius: 20px; font-size: .8rem; font-weight: 600; }
        .aksi-link { color: #7d1f1b; font-weight: 600; text-decoration: none; margin-right: 12px; }
        .aksi-hapus { color: #9d2824; }
        @media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">

    <header class="topbar">
        <div>
            <p class="breadcrumb">Admin / Pengiriman</p>
            <h1>Manajemen Pengiriman</h1>
            <p class="welcome">Atur wilayah pengiriman dan biaya ongkirnya.</p>
        </div>
    </header>

    <?php if ($pesan !== ""): ?>
        <div class="kotak-pesan <?= $jenisPesan ?>"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <section class="kartu-admin">
        <h2 style="margin-bottom:16px;"><?= $form['id'] > 0 ? 'Edit Wilayah' : 'Tambah Wilayah' ?></h2>

        <form method="POST" action="pengiriman.php">
            <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">

            <div class="form-grid">
                <div>
                    <label for="wilayah">Nama Wilayah</label>
                    <input type="text" id="wilayah" name="wilayah" required maxlength="100"
                           value="<?= htmlspecialchars($form['wilayah']) ?>">
                </div>

                <div>
                    <label for="biaya">Biaya (Rp)</label>
                    <input type="number" id="biaya" name="biaya" min="0" required
                           value="<?= (int)$form['biaya'] ?>">
                </div>

                <div>
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="Aktif" <?= $form['status'] === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="Tidak Aktif" <?= $form['status'] === 'Tidak Aktif' ? 'selected' : '' ?>>Tidak Aktif</option>
                    </select>
                </div>
            </div>

            <div style="margin-top:18px;">
                <button type="submit" class="btn-admin"><?= $form['id'] > 0 ? 'Simpan Perubahan' : 'Tambah Wilayah' ?></button>
                <?php if ($form['id'] > 0): ?>
                    <a href="pengiriman.php" class="btn-batal">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="kartu-admin">
        <h2 style="margin-bottom:16px;">Daftar Wilayah</h2>

        <table class="tabel-admin">
            <thead>
                <tr>
                    <th>Wilayah</th>
                    <th>Biaya</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($daftar && mysqli_num_rows($daftar) > 0): ?>
                    <?php while ($r = mysqli_fetch_assoc($daftar)): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['wilayah']) ?></td>
                            <td>Rp <?= number_format($r['biaya'], 0, ',', '.') ?></td>
                            <td>
                                <span class="<?= $r['status'] === 'Aktif' ? 'badge-aktif' : 'badge-nonaktif' ?>">
                                    <?= htmlspecialchars($r['status']) ?>
                                </span>
                            </td>
                            <td>
                                <a class="aksi-link" href="pengiriman.php?edit=<?= (int)$r['id'] ?>">Edit</a>
                                <a class="aksi-link aksi-hapus" href="pengiriman.php?hapus=<?= (int)$r['id'] ?>"
                                   onclick="return confirm('Hapus wilayah ini?')">Hapus</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4">Belum ada data pengiriman.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>

</main>

</body>
</html>