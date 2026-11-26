<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'database.php';

$admin_username = $_SESSION['admin_username'] ?? 'Admin';
$pesan = "";

// =======================
// SIMPAN STOK
// =======================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stokInput = $_POST['stok'] ?? [];

    foreach ($stokInput as $id => $nilai) {
        $id = (int)$id;
        $nilai = trim($nilai);

        if ($nilai === '') {
            // Kosong = tidak dibatasi
            $stmt = mysqli_prepare($conn, "UPDATE menu SET stok = NULL WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
        } else {
            $jumlah = max(0, (int)$nilai);
            $stmt = mysqli_prepare($conn, "UPDATE menu SET stok = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $jumlah, $id);
        }
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    header("Location: stok_menu.php?status=simpan");
    exit;
}

if (isset($_GET['status']) && $_GET['status'] === 'simpan') {
    $pesan = "Stok menu berhasil disimpan.";
}

$daftar = mysqli_query($conn, "SELECT id, nama_menu, kategori, stok, status FROM menu ORDER BY kategori ASC, nama_menu ASC");

// Hitung ringkasan
$jumlahHabis = 0;
$jumlahMenipis = 0;
$semua = [];
while ($r = mysqli_fetch_assoc($daftar)) {
    if ($r['stok'] !== null) {
        if ((int)$r['stok'] === 0) $jumlahHabis++;
        elseif ((int)$r['stok'] <= 3) $jumlahMenipis++;
    }
    $semua[] = $r;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stok Menu | RM Rajo Salero</title>
    <link rel="stylesheet" href="dashboard.css">
    <style>
        .kotak-pesan { padding: 14px 18px; border-radius: 10px; margin: 0 0 20px; background: #e6f4ea; color: #1e6b34; }
        .kartu-admin { background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 4px 14px rgba(0,0,0,.06); margin-bottom: 24px; }
        .ringkasan { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 24px; }
        .ringkasan .kartu-admin { margin: 0; }
        .ringkasan small { color: #806b5d; }
        .ringkasan strong { display: block; font-family: 'Cormorant Garamond', serif; font-size: 2rem; color: #7d1f1b; margin-top: 6px; }
        table.tabel-admin { width: 100%; border-collapse: collapse; }
        table.tabel-admin th, table.tabel-admin td { text-align: left; padding: 11px 10px; border-bottom: 1px solid #eee2d7; vertical-align: middle; }
        table.tabel-admin th { color: #806b5d; font-size: .8rem; text-transform: uppercase; letter-spacing: .03em; }
        .input-stok { width: 110px; padding: 8px 10px; border: 1px solid #d8c9bc; border-radius: 8px; font-family: inherit; }
        .badge { padding: 4px 10px; border-radius: 20px; font-size: .8rem; font-weight: 600; display: inline-block; }
        .b-habis { background: #fbe7e6; color: #9d2824; }
        .b-menipis { background: #fff3d6; color: #8a6100; }
        .b-tersedia { background: #e6f4ea; color: #1e6b34; }
        .b-tanpa { background: #eee; color: #666; }
        .btn-admin { margin-top: 16px; padding: 11px 22px; background: #7d1f1b; color: #fff; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .btn-admin:hover { background: #9d2824; }
        .teks-kecil { color: #806b5d; font-size: .85rem; }
        @media (max-width: 768px) { .ringkasan { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">

    <header class="topbar">
        <div>
            <p class="breadcrumb">Admin / Stok Menu</p>
            <h1>Stok Menu</h1>
            <p class="welcome">Stok berkurang otomatis saat pesanan dibuat. Kosongkan kolom untuk menu yang tidak dibatasi.</p>
        </div>
    </header>

    <?php if ($pesan !== ""): ?>
        <div class="kotak-pesan"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <div class="ringkasan">
        <div class="kartu-admin">
            <small>Stok habis</small>
            <strong><?= $jumlahHabis ?></strong>
        </div>
        <div class="kartu-admin">
            <small>Stok menipis (1 sampai 3 porsi)</small>
            <strong><?= $jumlahMenipis ?></strong>
        </div>
        <div class="kartu-admin">
            <small>Total menu</small>
            <strong><?= count($semua) ?></strong>
        </div>
    </div>

    <form method="POST" action="stok_menu.php">
        <section class="kartu-admin">
            <table class="tabel-admin">
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Kategori</th>
                        <th>Stok (porsi)</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($semua as $m): ?>
                        <?php
                        if ($m['stok'] === null) {
                            $badge = '<span class="badge b-tanpa">Tidak dibatasi</span>';
                        } elseif ((int)$m['stok'] === 0) {
                            $badge = '<span class="badge b-habis">Habis</span>';
                        } elseif ((int)$m['stok'] <= 3) {
                            $badge = '<span class="badge b-menipis">Menipis</span>';
                        } else {
                            $badge = '<span class="badge b-tersedia">Tersedia</span>';
                        }
                        ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($m['nama_menu']) ?></strong>
                                <?= $m['status'] === 'nonaktif' ? '<span class="teks-kecil">(nonaktif)</span>' : '' ?>
                            </td>
                            <td><?= htmlspecialchars($m['kategori']) ?></td>
                            <td>
                                <input type="number" class="input-stok" min="0"
                                       name="stok[<?= (int)$m['id'] ?>]"
                                       value="<?= $m['stok'] === null ? '' : (int)$m['stok'] ?>"
                                       placeholder="Tidak dibatasi">
                            </td>
                            <td><?= $badge ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <button type="submit" class="btn-admin">Simpan Stok</button>
        </section>
    </form>

</main>

</body>
</html>