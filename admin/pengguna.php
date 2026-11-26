<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'database.php';

$admin_username = $_SESSION['admin_username'] ?? 'Admin';
$idSaya = (int)$_SESSION['admin_id'];
$peranValid = ['admin' => 'Admin', 'staf' => 'Staf', 'kasir' => 'Kasir'];

$pesan = "";
$jenisPesan = "sukses";

// Hitung Super Admin aktif (agar tidak ada toko tanpa Super Admin)
function jumlahSuperAdminAktif($conn, $kecuali = 0) {
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS jml FROM admin WHERE peran = 'admin' AND aktif = 1 AND id <> ?");
    mysqli_stmt_bind_param($stmt, "i", $kecuali);
    mysqli_stmt_execute($stmt);
    $jml = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['jml'];
    mysqli_stmt_close($stmt);
    return $jml;
}

// =======================
// HAPUS
// =======================
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];

    if ($id === $idSaya) {
        header("Location: pengguna.php?status=gagal_diri");
        exit;
    }

    $stmt = mysqli_prepare($conn, "SELECT peran FROM admin WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $target = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($target && $target['peran'] === 'admin' && jumlahSuperAdminAktif($conn, $id) === 0) {
        header("Location: pengguna.php?status=gagal_terakhir");
        exit;
    }

    $del = mysqli_prepare($conn, "DELETE FROM admin WHERE id = ?");
    mysqli_stmt_bind_param($del, "i", $id);
    mysqli_stmt_execute($del);
    mysqli_stmt_close($del);

    header("Location: pengguna.php?status=hapus");
    exit;
}

// =======================
// SIMPAN (TAMBAH / EDIT)
// =======================
$form = ['id' => 0, 'nama' => '', 'username' => '', 'peran' => 'staf', 'aktif' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = (int)($_POST['id'] ?? 0);
    $nama     = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $peran    = $_POST['peran'] ?? '';
    $aktif    = isset($_POST['aktif']) ? 1 : 0;

    $form = ['id' => $id, 'nama' => $nama, 'username' => $username, 'peran' => $peran, 'aktif' => $aktif];

    if ($nama === '' || $username === '') {
        $pesan = "Nama dan username wajib diisi.";
        $jenisPesan = "error";
    } elseif (!isset($peranValid[$peran])) {
        $pesan = "Peran tidak valid.";
        $jenisPesan = "error";
    } elseif ($id === 0 && strlen($password) < 6) {
        $pesan = "Password minimal 6 karakter.";
        $jenisPesan = "error";
    } elseif ($id > 0 && $password !== '' && strlen($password) < 6) {
        $pesan = "Password baru minimal 6 karakter.";
        $jenisPesan = "error";
    } else {
        // Username harus unik
        $cek = mysqli_prepare($conn, "SELECT id FROM admin WHERE username = ? AND id <> ?");
        mysqli_stmt_bind_param($cek, "si", $username, $id);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);
        $dipakai = mysqli_stmt_num_rows($cek) > 0;
        mysqli_stmt_close($cek);

        if ($dipakai) {
            $pesan = "Username sudah dipakai.";
            $jenisPesan = "error";
        } elseif ($id > 0 && $id === $idSaya && ($peran !== 'admin' || $aktif === 0)) {
            $pesan = "Anda tidak bisa menurunkan peran atau menonaktifkan akun Anda sendiri.";
            $jenisPesan = "error";
        } elseif ($id > 0 && jumlahSuperAdminAktif($conn, $id) === 0 && ($peran !== 'admin' || $aktif === 0)) {
            $pesan = "Harus ada minimal satu Admin yang aktif.";
            $jenisPesan = "error";
        } else {
            if ($id > 0) {
                if ($password !== '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = mysqli_prepare($conn, "UPDATE admin SET nama = ?, username = ?, peran = ?, aktif = ?, password = ? WHERE id = ?");
                    mysqli_stmt_bind_param($stmt, "sssisi", $nama, $username, $peran, $aktif, $hash, $id);
                } else {
                    $stmt = mysqli_prepare($conn, "UPDATE admin SET nama = ?, username = ?, peran = ?, aktif = ? WHERE id = ?");
                    mysqli_stmt_bind_param($stmt, "sssii", $nama, $username, $peran, $aktif, $id);
                }
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($conn, "INSERT INTO admin (nama, username, password, peran, aktif) VALUES (?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "ssssi", $nama, $username, $hash, $peran, $aktif);
            }
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            header("Location: pengguna.php?status=simpan");
            exit;
        }
    }
}

// Isi form untuk mode edit
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $idEdit = (int)$_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT id, nama, username, peran, aktif FROM admin WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $idEdit);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($row) {
        $form = [
            'id' => (int)$row['id'], 'nama' => $row['nama'], 'username' => $row['username'],
            'peran' => $row['peran'], 'aktif' => (int)$row['aktif']
        ];
    }
}

if (isset($_GET['status'])) {
    $pesanRedirect = [
        'simpan'         => ["Data pengguna berhasil disimpan.", "sukses"],
        'hapus'          => ["Pengguna berhasil dihapus.", "sukses"],
        'gagal_diri'     => ["Anda tidak bisa menghapus akun sendiri.", "error"],
        'gagal_terakhir' => ["Tidak bisa menghapus Admin terakhir.", "error"]
    ];
    if (isset($pesanRedirect[$_GET['status']])) {
        [$pesan, $jenisPesan] = $pesanRedirect[$_GET['status']];
    }
}

$daftar = mysqli_query($conn, "SELECT id, nama, username, peran, aktif FROM admin ORDER BY peran ASC, nama ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengguna | RM Rajo Salero</title>
    <link rel="stylesheet" href="dashboard.css">
    <style>
        .kotak-pesan { padding: 14px 18px; border-radius: 10px; margin: 0 0 20px; }
        .kotak-pesan.sukses { background: #e6f4ea; color: #1e6b34; }
        .kotak-pesan.error  { background: #fbe7e6; color: #9d2824; }
        .kartu-admin { background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 4px 14px rgba(0,0,0,.06); margin-bottom: 24px; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 14px; align-items: end; }
        .form-grid label { display: block; font-weight: 600; margin-bottom: 6px; font-size: .9rem; }
        .form-grid input, .form-grid select { width: 100%; padding: 10px 12px; border: 1px solid #d8c9bc; border-radius: 8px; font-family: inherit; box-sizing: border-box; }
        .cek-aktif { display: flex; align-items: center; gap: 8px; padding-bottom: 10px; }
        .btn-admin { padding: 11px 20px; background: #7d1f1b; color: #fff; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .btn-admin:hover { background: #9d2824; }
        .btn-batal { display: inline-block; margin-left: 8px; color: #7d1f1b; font-weight: 600; text-decoration: none; }
        table.tabel-admin { width: 100%; border-collapse: collapse; }
        table.tabel-admin th, table.tabel-admin td { text-align: left; padding: 12px 10px; border-bottom: 1px solid #eee2d7; }
        table.tabel-admin th { color: #806b5d; font-size: .8rem; text-transform: uppercase; letter-spacing: .03em; }
        .badge { padding: 4px 10px; border-radius: 20px; font-size: .8rem; font-weight: 600; display: inline-block; }
        .badge-aktif { background: #e6f4ea; color: #1e6b34; }
        .badge-nonaktif { background: #eee; color: #666; }
        .aksi-link { color: #7d1f1b; font-weight: 600; text-decoration: none; margin-right: 12px; }
        .aksi-hapus { color: #9d2824; }
        .teks-kecil { color: #806b5d; font-size: .85rem; }
        @media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">

    <header class="topbar">
        <div>
            <p class="breadcrumb">Admin / Pengguna</p>
            <h1>Pengguna & Hak Akses</h1>
            <p class="welcome">Kelola akun admin dan peran masing-masing.</p>
        </div>
    </header>

    <?php if ($pesan !== ""): ?>
        <div class="kotak-pesan <?= $jenisPesan ?>"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <section class="kartu-admin">
        <h2 style="margin-bottom:16px;"><?= $form['id'] > 0 ? 'Edit Pengguna' : 'Tambah Pengguna' ?></h2>

        <form method="POST" action="pengguna.php">
            <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">

            <div class="form-grid">
                <div>
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" required maxlength="100" value="<?= htmlspecialchars($form['nama']) ?>">
                </div>
                <div>
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required maxlength="50" value="<?= htmlspecialchars($form['username']) ?>">
                </div>
                <div>
                    <label for="peran">Peran</label>
                    <select id="peran" name="peran">
                        <?php foreach ($peranValid as $kode => $label): ?>
                            <option value="<?= $kode ?>" <?= $form['peran'] === $kode ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="password"><?= $form['id'] > 0 ? 'Password Baru (kosongkan jika tidak diganti)' : 'Password (minimal 6 karakter)' ?></label>
                    <input type="password" id="password" name="password" <?= $form['id'] > 0 ? '' : 'required' ?>>
                </div>
                <div>
                    <label class="cek-aktif">
                        <input type="checkbox" name="aktif" value="1" <?= $form['aktif'] ? 'checked' : '' ?>>
                        Akun aktif
                    </label>
                </div>
            </div>

            <div style="margin-top:18px;">
                <button type="submit" class="btn-admin"><?= $form['id'] > 0 ? 'Simpan Perubahan' : 'Tambah Pengguna' ?></button>
                <?php if ($form['id'] > 0): ?>
                    <a href="pengguna.php" class="btn-batal">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="kartu-admin">
        <h2 style="margin-bottom:16px;">Daftar Pengguna</h2>

        <table class="tabel-admin">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Peran</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($u = mysqli_fetch_assoc($daftar)): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($u['nama']) ?></strong>
                            <?= (int)$u['id'] === $idSaya ? '<span class="teks-kecil">(Anda)</span>' : '' ?>
                        </td>
                        <td><?= htmlspecialchars($u['username']) ?></td>
                        <td><?= $peranValid[$u['peran']] ?? htmlspecialchars($u['peran']) ?></td>
                        <td>
                            <span class="badge <?= (int)$u['aktif'] ? 'badge-aktif' : 'badge-nonaktif' ?>">
                                <?= (int)$u['aktif'] ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td>
                            <a class="aksi-link" href="pengguna.php?edit=<?= (int)$u['id'] ?>">Edit</a>
                            <?php if ((int)$u['id'] !== $idSaya): ?>
                                <a class="aksi-link aksi-hapus" href="pengguna.php?hapus=<?= (int)$u['id'] ?>"
                                   onclick="return confirm('Hapus pengguna ini?')">Hapus</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </section>

</main>

</body>
</html>