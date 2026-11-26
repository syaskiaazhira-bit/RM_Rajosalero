<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'database.php';

$admin_username = $_SESSION['admin_username'] ?? 'Admin';
$cari = trim($_GET['q'] ?? '');

// Satu pelanggan = satu nomor HP (termasuk pesanan sebagai tamu maupun akun)
$hasil = mysqli_query($conn,
    "SELECT
        p.nomor_hp,
        (SELECT p2.nama_pelanggan FROM pesanan p2 WHERE p2.nomor_hp = p.nomor_hp ORDER BY p2.id DESC LIMIT 1) AS nama,
        COUNT(*) AS jml_pesanan,
        COALESCE(SUM(CASE WHEN p.status <> 'Dibatalkan' THEN p.total_harga ELSE 0 END), 0) AS total_belanja,
        MIN(p.created_at) AS pertama,
        MAX(p.created_at) AS terakhir,
        MAX(p.pelanggan_id) AS akun_id
     FROM pesanan p
     WHERE p.nomor_hp <> ''
     GROUP BY p.nomor_hp
     ORDER BY total_belanja DESC"
);

$semua = [];
while ($r = mysqli_fetch_assoc($hasil)) {
    $jml = (int)$r['jml_pesanan'];
    $r['segmen'] = $jml >= 5 ? 'Setia' : ($jml >= 2 ? 'Reguler' : 'Baru');
    $r['perlu_diajak'] = strtotime($r['terakhir']) < strtotime('-30 days');
    $semua[] = $r;
}

// Filter pencarian (nama atau nomor HP)
$daftar = array_values(array_filter($semua, function ($r) use ($cari) {
    if ($cari === '') return true;
    return stripos($r['nama'] ?? '', $cari) !== false || stripos($r['nomor_hp'], $cari) !== false;
}));

$totalPelanggan = count($semua);
$totalSetia     = count(array_filter($semua, fn($r) => $r['segmen'] === 'Setia'));
$baruBulanIni   = count(array_filter($semua, fn($r) => date('Y-m', strtotime($r['pertama'])) === date('Y-m')));
$perluDiajak    = count(array_filter($semua, fn($r) => $r['perlu_diajak']));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRM Pelanggan | RM Rajo Salero</title>
    <link rel="stylesheet" href="dashboard.css">
    <style>
        .kartu-admin { background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 4px 14px rgba(0,0,0,.06); margin-bottom: 24px; }
        .ringkasan { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
        .ringkasan .kartu-admin { margin: 0; }
        .ringkasan small { color: #806b5d; font-size: .85rem; }
        .ringkasan strong { display: block; font-family: 'Cormorant Garamond', serif; font-size: 2rem; color: #7d1f1b; margin-top: 6px; }
        .cari-form { display: flex; gap: 10px; margin-bottom: 18px; }
        .cari-form input { flex: 1; padding: 10px 14px; border: 1px solid #d8c9bc; border-radius: 8px; font-family: inherit; }
        .btn-admin { padding: 10px 18px; background: #7d1f1b; color: #fff; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; font-family: inherit; text-decoration: none; }
        table.tabel-admin { width: 100%; border-collapse: collapse; }
        table.tabel-admin th, table.tabel-admin td { text-align: left; padding: 12px 10px; border-bottom: 1px solid #eee2d7; vertical-align: middle; }
        table.tabel-admin th { color: #806b5d; font-size: .8rem; text-transform: uppercase; letter-spacing: .03em; }
        .badge { padding: 4px 10px; border-radius: 20px; font-size: .8rem; font-weight: 600; display: inline-block; }
        .badge-setia { background: #fff3d6; color: #8a6100; }
        .badge-reguler { background: #dbeafe; color: #1e4f8a; }
        .badge-baru { background: #e6f4ea; color: #1e6b34; }
        .badge-diajak { background: #fbe7e6; color: #9d2824; }
        .teks-kecil { color: #806b5d; font-size: .85rem; }
        .aksi-link { color: #7d1f1b; font-weight: 600; text-decoration: none; }
        @media (max-width: 900px) { .ringkasan { grid-template-columns: 1fr 1fr; } }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">

    <header class="topbar">
        <div>
            <p class="breadcrumb">Admin / CRM</p>
            <h1>CRM Pelanggan</h1>
            <p class="welcome">Kenali pelanggan setia dan siapa yang perlu diajak kembali.</p>
        </div>
    </header>

    <div class="ringkasan">
        <div class="kartu-admin">
            <small>Total pelanggan</small>
            <strong><?= $totalPelanggan ?></strong>
        </div>
        <div class="kartu-admin">
            <small>Pelanggan setia (5+ pesanan)</small>
            <strong><?= $totalSetia ?></strong>
        </div>
        <div class="kartu-admin">
            <small>Pelanggan baru bulan ini</small>
            <strong><?= $baruBulanIni ?></strong>
        </div>
        <div class="kartu-admin">
            <small>Perlu diajak kembali (&gt;30 hari)</small>
            <strong><?= $perluDiajak ?></strong>
        </div>
    </div>

    <section class="kartu-admin">
        <form class="cari-form" method="GET">
            <input type="text" name="q" placeholder="Cari nama atau nomor HP..." value="<?= htmlspecialchars($cari) ?>">
            <button type="submit" class="btn-admin">Cari</button>
        </form>

        <table class="tabel-admin">
            <thead>
                <tr>
                    <th>Pelanggan</th>
                    <th>Pesanan</th>
                    <th>Total Belanja</th>
                    <th>Terakhir Pesan</th>
                    <th>Segmen</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($daftar)): ?>
                    <?php foreach ($daftar as $r): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($r['nama'] ?? '-') ?></strong><br>
                                <span class="teks-kecil"><?= htmlspecialchars($r['nomor_hp']) ?>
                                    · <?= $r['akun_id'] ? 'Punya akun' : 'Tamu' ?></span>
                            </td>
                            <td><?= (int)$r['jml_pesanan'] ?></td>
                            <td>Rp <?= number_format($r['total_belanja'], 0, ',', '.') ?></td>
                            <td><?= date('d M Y', strtotime($r['terakhir'])) ?></td>
                            <td>
                                <span class="badge badge-<?= strtolower($r['segmen']) ?>"><?= $r['segmen'] ?></span>
                                <?php if ($r['perlu_diajak']): ?>
                                    <span class="badge badge-diajak">Diajak kembali</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a class="aksi-link" href="crm_detail.php?hp=<?= urlencode($r['nomor_hp']) ?>">Lihat</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6">Belum ada data pelanggan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>

</main>

</body>
</html>