<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'database.php';

$admin_username = $_SESSION['admin_username'] ?? 'Admin';

// Nomor HP dibersihkan dari karakter selain angka dan +
$hp = substr(preg_replace('/[^0-9+]/', '', $_GET['hp'] ?? ''), 0, 20);
if ($hp === '') {
    header("Location: crm.php");
    exit;
}

// Simpan catatan interaksi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $catatan = trim($_POST['catatan'] ?? '');
    if ($catatan !== '') {
        $stmt = mysqli_prepare($conn, "INSERT INTO crm_catatan (nomor_hp, catatan) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "ss", $hp, $catatan);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    header("Location: crm_detail.php?hp=" . urlencode($hp) . "&status=catatan");
    exit;
}

// Profil dari pesanan terakhir
$stmt = mysqli_prepare($conn, "SELECT nama_pelanggan, pelanggan_id FROM pesanan WHERE nomor_hp = ? ORDER BY id DESC LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $hp);
mysqli_stmt_execute($stmt);
$profil = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$profil) {
    header("Location: crm.php");
    exit;
}

// Akun pelanggan (jika ada)
$akun = null;
if (!empty($profil['pelanggan_id'])) {
    $stmt = mysqli_prepare($conn, "SELECT nama, created_at FROM pelanggan WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $profil['pelanggan_id']);
    mysqli_stmt_execute($stmt);
    $akun = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

// Riwayat pesanan
$stmt = mysqli_prepare($conn,
    "SELECT id, total_harga, status, metode_pembayaran, created_at FROM pesanan
     WHERE nomor_hp = ? ORDER BY id DESC"
);
mysqli_stmt_bind_param($stmt, "s", $hp);
mysqli_stmt_execute($stmt);
$pesananList = [];
$resPes = mysqli_stmt_get_result($stmt);
while ($r = mysqli_fetch_assoc($resPes)) {
    $pesananList[] = $r;
}
mysqli_stmt_close($stmt);

$totalBelanja = 0;
foreach ($pesananList as $p) {
    if ($p['status'] !== 'Dibatalkan') $totalBelanja += (int)$p['total_harga'];
}

// Menu favorit (tanpa nasi tambahan dan ongkir)
$stmt = mysqli_prepare($conn,
    "SELECT d.nama_menu, SUM(d.jumlah) AS jml
     FROM detail_pesanan d JOIN pesanan p ON p.id = d.pesanan_id
     WHERE p.nomor_hp = ? AND p.status <> 'Dibatalkan'
       AND d.nama_menu NOT LIKE 'Nasi tambahan%' AND d.nama_menu NOT LIKE 'Ongkir%'
     GROUP BY d.nama_menu ORDER BY jml DESC LIMIT 5"
);
mysqli_stmt_bind_param($stmt, "s", $hp);
mysqli_stmt_execute($stmt);
$favorit = [];
$resFav = mysqli_stmt_get_result($stmt);
while ($r = mysqli_fetch_assoc($resFav)) {
    $favorit[] = $r;
}
mysqli_stmt_close($stmt);

// Catatan interaksi
$stmt = mysqli_prepare($conn, "SELECT id, catatan, created_at FROM crm_catatan WHERE nomor_hp = ? ORDER BY id DESC");
mysqli_stmt_bind_param($stmt, "s", $hp);
mysqli_stmt_execute($stmt);
$catatanList = [];
$resCat = mysqli_stmt_get_result($stmt);
while ($r = mysqli_fetch_assoc($resCat)) {
    $catatanList[] = $r;
}
mysqli_stmt_close($stmt);

$pesanSukses = (isset($_GET['status']) && $_GET['status'] === 'catatan') ? "Catatan berhasil disimpan." : "";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pelanggan | RM Rajo Salero</title>
    <link rel="stylesheet" href="dashboard.css">
    <style>
        .kartu-admin { background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 4px 14px rgba(0,0,0,.06); margin-bottom: 24px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
        .info-baris { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #eee2d7; }
        .info-baris span { color: #806b5d; }
        table.tabel-admin { width: 100%; border-collapse: collapse; }
        table.tabel-admin th, table.tabel-admin td { text-align: left; padding: 10px; border-bottom: 1px solid #eee2d7; }
        table.tabel-admin th { color: #806b5d; font-size: .8rem; text-transform: uppercase; }
        .kotak-pesan { padding: 14px 18px; border-radius: 10px; margin: 0 0 20px; background: #e6f4ea; color: #1e6b34; }
        .catatan-item { padding: 12px 0; border-bottom: 1px solid #eee2d7; }
        .catatan-item small { color: #806b5d; }
        .form-catatan textarea { width: 100%; min-height: 90px; padding: 10px 12px; border: 1px solid #d8c9bc; border-radius: 8px; font-family: inherit; box-sizing: border-box; }
        .btn-admin { margin-top: 10px; padding: 10px 18px; background: #7d1f1b; color: #fff; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .btn-admin:hover { background: #9d2824; }
        .aksi-link { color: #7d1f1b; font-weight: 600; text-decoration: none; }
        @media (max-width: 900px) { .grid-2 { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">

    <header class="topbar">
        <div>
            <p class="breadcrumb"><a href="crm.php" class="aksi-link">Admin / CRM</a> / Detail</p>
            <h1><?= htmlspecialchars($profil['nama_pelanggan']) ?></h1>
            <p class="welcome"><?= htmlspecialchars($hp) ?></p>
        </div>
    </header>

    <?php if ($pesanSukses !== ""): ?>
        <div class="kotak-pesan"><?= htmlspecialchars($pesanSukses) ?></div>
    <?php endif; ?>

    <div class="grid-2">

        <section class="kartu-admin">
            <h2 style="margin-bottom:12px;">Profil</h2>

            <div class="info-baris"><span>Nama</span><strong><?= htmlspecialchars($profil['nama_pelanggan']) ?></strong></div>
            <div class="info-baris"><span>Nomor HP</span><strong><?= htmlspecialchars($hp) ?></strong></div>
            <div class="info-baris"><span>Status akun</span><strong><?= $akun ? 'Punya akun sejak ' . date('d M Y', strtotime($akun['created_at'])) : 'Tamu (belum punya akun)' ?></strong></div>
            <div class="info-baris"><span>Jumlah pesanan</span><strong><?= count($pesananList) ?></strong></div>
            <div class="info-baris" style="border-bottom:none;"><span>Total belanja</span><strong>Rp <?= number_format($totalBelanja, 0, ',', '.') ?></strong></div>
        </section>

        <section class="kartu-admin">
            <h2 style="margin-bottom:12px;">Menu Favorit</h2>

            <?php if (!empty($favorit)): ?>
                <?php foreach ($favorit as $f): ?>
                    <div class="info-baris">
                        <span><?= htmlspecialchars($f['nama_menu']) ?></span>
                        <strong><?= (int)$f['jml'] ?> porsi</strong>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="teks-kecil" style="color:#806b5d;">Belum ada data menu.</p>
            <?php endif; ?>
        </section>

    </div>

    <section class="kartu-admin">
        <h2 style="margin-bottom:12px;">Riwayat Pesanan</h2>

        <table class="tabel-admin">
            <thead>
                <tr>
                    <th>Pesanan</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pesananList as $p): ?>
                    <tr>
                        <td>#<?= (int)$p['id'] ?></td>
                        <td><?= date('d M Y, H:i', strtotime($p['created_at'])) ?></td>
                        <td>Rp <?= number_format($p['total_harga'], 0, ',', '.') ?></td>
                        <td><?= htmlspecialchars($p['metode_pembayaran']) ?></td>
                        <td><?= htmlspecialchars($p['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="kartu-admin">
        <h2 style="margin-bottom:12px;">Catatan Interaksi</h2>

        <form class="form-catatan" method="POST" action="crm_detail.php?hp=<?= urlencode($hp) ?>">
            <textarea name="catatan" placeholder="Contoh: Pelanggan minta nasi extra pedas, sudah dihubungi lewat WhatsApp..." required></textarea>
            <button type="submit" class="btn-admin">Simpan Catatan</button>
        </form>

        <div style="margin-top:20px;">
            <?php if (empty($catatanList)): ?>
                <p style="color:#806b5d;">Belum ada catatan.</p>
            <?php endif; ?>

            <?php foreach ($catatanList as $c): ?>
                <div class="catatan-item">
                    <small><?= date('d M Y, H:i', strtotime($c['created_at'])) ?></small>
                    <p style="margin:4px 0 0;"><?= nl2br(htmlspecialchars($c['catatan'])) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

</main>

</body>
</html>