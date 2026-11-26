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

$folderUpload = __DIR__ . '/../images/kategori/';
$folderWeb    = 'images/kategori/';

// =======================
// HAPUS
// =======================
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];

    $stmt = mysqli_prepare($conn, "SELECT nama, gambar FROM kategori WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $kat = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($kat) {
        // Kategori yang masih dipakai menu tidak boleh dihapus
        $cek = mysqli_prepare($conn, "SELECT COUNT(*) AS jml FROM menu WHERE kategori = ?");
        mysqli_stmt_bind_param($cek, "s", $kat['nama']);
        mysqli_stmt_execute($cek);
        $jml = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($cek))['jml'];
        mysqli_stmt_close($cek);

        if ($jml > 0) {
            header("Location: kategori.php?status=gagal_hapus");
            exit;
        }

        $del = mysqli_prepare($conn, "DELETE FROM kategori WHERE id = ?");
        mysqli_stmt_bind_param($del, "i", $id);
        mysqli_stmt_execute($del);
        mysqli_stmt_close($del);

        if (!empty($kat['gambar']) && file_exists(__DIR__ . '/../' . $kat['gambar'])) {
            unlink(__DIR__ . '/../' . $kat['gambar']);
        }
    }

    header("Location: kategori.php?status=hapus");
    exit;
}

// =======================
// SIMPAN (TAMBAH / EDIT)
// =======================
$form = ['id' => 0, 'nama' => '', 'urutan' => 0, 'status' => 'aktif', 'gambar' => '', 'nama_lama' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['id']        = (int)($_POST['id'] ?? 0);
    $form['nama']      = trim($_POST['nama'] ?? '');
    $form['urutan']    = (int)($_POST['urutan'] ?? 0);
    $form['status']    = ($_POST['status'] ?? '') === 'nonaktif' ? 'nonaktif' : 'aktif';
    $form['gambar']    = $_POST['gambar_lama'] ?? '';
    $form['nama_lama'] = $_POST['nama_lama'] ?? '';

    $gambarBaru = $form['gambar'];
    $error = "";

    if ($form['nama'] === '') {
        $error = "Nama kategori tidak boleh kosong.";
    }

    // Nama harus unik
    if ($error === "") {
        $cek = mysqli_prepare($conn, "SELECT id FROM kategori WHERE nama = ? AND id <> ?");
        mysqli_stmt_bind_param($cek, "si", $form['nama'], $form['id']);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);
        if (mysqli_stmt_num_rows($cek) > 0) {
            $error = "Nama kategori sudah dipakai.";
        }
        mysqli_stmt_close($cek);
    }

    // Upload gambar (opsional)
    if ($error === "" && isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
        $boleh = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($ext, $boleh) || $_FILES['gambar']['size'] > 2 * 1024 * 1024) {
            $error = "Gambar harus JPG, PNG, atau WEBP, maksimal 2 MB.";
        } else {
            if (!is_dir($folderUpload)) {
                mkdir($folderUpload, 0777, true);
            }
            $namaFile = 'kat_' . time() . '_' . rand(100, 999) . '.' . $ext;

            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $folderUpload . $namaFile)) {
                // Hapus gambar lama bila diganti
                if ($form['gambar'] !== '' && file_exists(__DIR__ . '/../' . $form['gambar'])) {
                    unlink(__DIR__ . '/../' . $form['gambar']);
                }
                $gambarBaru = $folderWeb . $namaFile;
            } else {
                $error = "Gambar gagal diunggah.";
            }
        }
    }

    if ($error !== "") {
        $pesan = $error;
        $jenisPesan = "error";
    } else {
        mysqli_begin_transaction($conn);
        try {
            if ($form['id'] > 0) {
                $stmt = mysqli_prepare($conn, "UPDATE kategori SET nama = ?, gambar = ?, urutan = ?, status = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "ssisi", $form['nama'], $gambarBaru, $form['urutan'], $form['status'], $form['id']);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                // Kalau nama diganti, menu yang memakai nama lama ikut diperbarui
                if ($form['nama_lama'] !== '' && $form['nama_lama'] !== $form['nama']) {
                    $upd = mysqli_prepare($conn, "UPDATE menu SET kategori = ? WHERE kategori = ?");
                    mysqli_stmt_bind_param($upd, "ss", $form['nama'], $form['nama_lama']);
                    mysqli_stmt_execute($upd);
                    mysqli_stmt_close($upd);
                }
            } else {
                $stmt = mysqli_prepare($conn, "INSERT INTO kategori (nama, gambar, urutan, status) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "ssis", $form['nama'], $gambarBaru, $form['urutan'], $form['status']);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            mysqli_commit($conn);
        } catch (Throwable $e) {
            mysqli_rollback($conn);
        }

        header("Location: kategori.php?status=simpan");
        exit;
    }
}

// Isi form untuk mode edit
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $idEdit = (int)$_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM kategori WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $idEdit);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($row) {
        $form = [
            'id'        => (int)$row['id'],
            'nama'      => $row['nama'],
            'urutan'    => (int)$row['urutan'],
            'status'    => $row['status'],
            'gambar'    => $row['gambar'] ?? '',
            'nama_lama' => $row['nama']
        ];
    }
}

// Pesan dari redirect
if (isset($_GET['status'])) {
    $pesanRedirect = [
        'simpan'       => "Kategori berhasil disimpan.",
        'hapus'        => "Kategori berhasil dihapus.",
        'gagal_hapus'  => "Kategori tidak bisa dihapus karena masih dipakai menu. Pindahkan menunya dulu, atau nonaktifkan kategorinya."
    ];
    $pesan = $pesanRedirect[$_GET['status']] ?? "";
    $jenisPesan = $_GET['status'] === 'gagal_hapus' ? "error" : "sukses";
}

$daftar = mysqli_query(
    $conn,
    "SELECT k.*, (SELECT COUNT(*) FROM menu m WHERE m.kategori = k.nama) AS jumlah_menu
     FROM kategori k ORDER BY k.urutan ASC, k.nama ASC"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori | RM Rajo Salero</title>
    <link rel="stylesheet" href="dashboard.css">
    <style>
        .kotak-pesan { padding: 14px 18px; border-radius: 10px; margin: 0 0 20px; }
        .kotak-pesan.sukses { background: #e6f4ea; color: #1e6b34; }
        .kotak-pesan.error  { background: #fbe7e6; color: #9d2824; }
        .kartu-admin { background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 4px 14px rgba(0,0,0,.06); margin-bottom: 24px; }
        .form-grid { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 14px; align-items: end; }
        .form-grid label { display: block; font-weight: 600; margin-bottom: 6px; font-size: .9rem; }
        .form-grid input, .form-grid select { width: 100%; padding: 10px 12px; border: 1px solid #d8c9bc; border-radius: 8px; font-family: inherit; box-sizing: border-box; }
        .form-gambar { margin-top: 14px; display: flex; gap: 16px; align-items: center; flex-wrap: wrap; }
        .preview-gambar { width: 90px; height: 90px; object-fit: cover; border-radius: 10px; border: 1px solid #eee2d7; }
        .btn-admin { padding: 11px 20px; background: #7d1f1b; color: #fff; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .btn-admin:hover { background: #9d2824; }
        .btn-batal { display: inline-block; margin-left: 8px; color: #7d1f1b; font-weight: 600; text-decoration: none; }
        table.tabel-admin { width: 100%; border-collapse: collapse; }
        table.tabel-admin th, table.tabel-admin td { text-align: left; padding: 12px 10px; border-bottom: 1px solid #eee2d7; vertical-align: middle; }
        table.tabel-admin th { color: #806b5d; font-size: .85rem; text-transform: uppercase; letter-spacing: .03em; }
        .thumb { width: 56px; height: 56px; object-fit: cover; border-radius: 8px; }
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
            <p class="breadcrumb">Admin / Kategori</p>
            <h1>Manajemen Kategori</h1>
            <p class="welcome">Atur kategori menu beserta gambarnya.</p>
        </div>
    </header>

    <?php if ($pesan !== ""): ?>
        <div class="kotak-pesan <?= $jenisPesan ?>"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <section class="kartu-admin">
        <h2 style="margin-bottom:16px;"><?= $form['id'] > 0 ? 'Edit Kategori' : 'Tambah Kategori' ?></h2>

        <form method="POST" action="kategori.php" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
            <input type="hidden" name="nama_lama" value="<?= htmlspecialchars($form['nama_lama']) ?>">
            <input type="hidden" name="gambar_lama" value="<?= htmlspecialchars($form['gambar']) ?>">

            <div class="form-grid">
                <div>
                    <label for="nama">Nama Kategori</label>
                    <input type="text" id="nama" name="nama" required maxlength="100"
                           value="<?= htmlspecialchars($form['nama']) ?>">
                </div>

                <div>
                    <label for="urutan">Urutan Tampil</label>
                    <input type="number" id="urutan" name="urutan" min="0"
                           value="<?= (int)$form['urutan'] ?>">
                </div>

                <div>
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="aktif" <?= $form['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="nonaktif" <?= $form['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>
            </div>

            <div class="form-gambar">
                <?php if ($form['gambar'] !== ''): ?>
                    <img class="preview-gambar" src="../<?= htmlspecialchars($form['gambar']) ?>" alt="Gambar kategori">
                <?php endif; ?>
                <div>
                    <label for="gambar" style="font-weight:600;font-size:.9rem;">Gambar Kategori (JPG/PNG/WEBP, maks 2 MB)</label><br>
                    <input type="file" id="gambar" name="gambar" accept=".jpg,.jpeg,.png,.webp">
                </div>
            </div>

            <div style="margin-top:18px;">
                <button type="submit" class="btn-admin"><?= $form['id'] > 0 ? 'Simpan Perubahan' : 'Tambah Kategori' ?></button>
                <?php if ($form['id'] > 0): ?>
                    <a href="kategori.php" class="btn-batal">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="kartu-admin">
        <h2 style="margin-bottom:16px;">Daftar Kategori</h2>

        <table class="tabel-admin">
            <thead>
                <tr>
                    <th>Gambar</th>
                    <th>Nama</th>
                    <th>Urutan</th>
                    <th>Jumlah Menu</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($daftar && mysqli_num_rows($daftar) > 0): ?>
                    <?php while ($r = mysqli_fetch_assoc($daftar)): ?>
                        <tr>
                            <td>
                                <?php if (!empty($r['gambar'])): ?>
                                    <img class="thumb" src="../<?= htmlspecialchars($r['gambar']) ?>" alt="">
                                <?php else: ?>
                                    <span style="color:#aaa;">Belum ada</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($r['nama']) ?></td>
                            <td><?= (int)$r['urutan'] ?></td>
                            <td><?= (int)$r['jumlah_menu'] ?></td>
                            <td>
                                <span class="<?= $r['status'] === 'aktif' ? 'badge-aktif' : 'badge-nonaktif' ?>">
                                    <?= htmlspecialchars(ucfirst($r['status'])) ?>
                                </span>
                            </td>
                            <td>
                                <a class="aksi-link" href="kategori.php?edit=<?= (int)$r['id'] ?>">Edit</a>
                                <a class="aksi-link aksi-hapus" href="kategori.php?hapus=<?= (int)$r['id'] ?>"
                                   onclick="return confirm('Hapus kategori ini?')">Hapus</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6">Belum ada kategori.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>

</main>

</body>
</html>