<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'database.php';

$admin_username = $_SESSION['admin_username'] ?? 'Admin';

$periode = (int)($_GET['periode'] ?? 7);
if (!in_array($periode, [7, 30, 90])) {
    $periode = 7;
}
$selisih = $periode - 1; // termasuk hari ini

function angka($conn, $sql) {
    $r = mysqli_fetch_assoc(mysqli_query($conn, $sql));
    return (int)($r['v'] ?? 0);
}

// ===== Ringkasan =====
$pengunjungHariIni = angka($conn, "SELECT COUNT(*) AS v FROM kunjungan WHERE DATE(created_at) = CURDATE()");
$pengunjungPeriode = angka($conn, "SELECT COUNT(*) AS v FROM kunjungan WHERE created_at >= CURDATE() - INTERVAL $selisih DAY");
$pesananPeriode    = angka($conn, "SELECT COUNT(*) AS v FROM pesanan WHERE created_at >= CURDATE() - INTERVAL $selisih DAY AND status <> 'Dibatalkan'");
$omzetPeriode      = angka($conn, "SELECT COALESCE(SUM(total_harga), 0) AS v FROM pesanan WHERE created_at >= CURDATE() - INTERVAL $selisih DAY AND status <> 'Dibatalkan'");

// ===== Rincian omzet (menu, nasi tambahan, ongkir) =====
$qRinci = mysqli_query($conn,
    "SELECT
        COALESCE(SUM(CASE WHEN d.nama_menu NOT LIKE 'Nasi tambahan%' AND d.nama_menu NOT LIKE 'Ongkir%' THEN d.subtotal ELSE 0 END), 0) AS menu,
        COALESCE(SUM(CASE WHEN d.nama_menu LIKE 'Nasi tambahan%' THEN d.subtotal ELSE 0 END), 0) AS nasi
     FROM detail_pesanan d
     JOIN pesanan p ON p.id = d.pesanan_id
     WHERE p.status <> 'Dibatalkan'
       AND p.created_at >= CURDATE() - INTERVAL $selisih DAY"
);
$rinci = mysqli_fetch_assoc($qRinci);
$rincianOmzet = [
    'Omzet menu'      => (int)$rinci['menu'],
    'Nasi tambahan'   => (int)$rinci['nasi']
];

// Ongkir dibayarkan ke layanan kurir (mis. Gojek), jadi bukan omzet toko
$omzetPeriode = (int)$rinci['menu'] + (int)$rinci['nasi'];

// ===== Grafik harian =====
$harian = [];
for ($i = $selisih; $i >= 0; $i--) {
    $tgl = date('Y-m-d', strtotime("-$i day"));
    $harian[$tgl] = ['kunjungan' => 0, 'pesanan' => 0];
}

$qKunj = mysqli_query($conn,
    "SELECT DATE(created_at) AS tgl, COUNT(*) AS jml FROM kunjungan
     WHERE created_at >= CURDATE() - INTERVAL $selisih DAY GROUP BY DATE(created_at)"
);
while ($r = mysqli_fetch_assoc($qKunj)) {
    if (isset($harian[$r['tgl']])) $harian[$r['tgl']]['kunjungan'] = (int)$r['jml'];
}

$qPes = mysqli_query($conn,
    "SELECT DATE(created_at) AS tgl, COUNT(*) AS jml FROM pesanan
     WHERE created_at >= CURDATE() - INTERVAL $selisih DAY AND status <> 'Dibatalkan'
     GROUP BY DATE(created_at)"
);
while ($r = mysqli_fetch_assoc($qPes)) {
    if (isset($harian[$r['tgl']])) $harian[$r['tgl']]['pesanan'] = (int)$r['jml'];
}

$maksGrafik = 1;
foreach ($harian as $h) {
    $maksGrafik = max($maksGrafik, $h['kunjungan'], $h['pesanan']);
}

// ===== Produk terlaris =====
$qTerlaris = mysqli_query($conn,
    "SELECT d.nama_menu, SUM(d.jumlah) AS jml, SUM(d.subtotal) AS omzet
     FROM detail_pesanan d
     JOIN pesanan p ON p.id = d.pesanan_id
     WHERE p.status <> 'Dibatalkan'
       AND p.created_at >= CURDATE() - INTERVAL $selisih DAY
       AND d.nama_menu NOT LIKE 'Ongkir%'
     GROUP BY d.nama_menu
     ORDER BY jml DESC
     LIMIT 10"
);

// ===== Status pesanan =====
$statusPesanan = ['Menunggu' => 0, 'Diproses' => 0, 'Selesai' => 0, 'Dibatalkan' => 0];
$qStatus = mysqli_query($conn,
    "SELECT status, COUNT(*) AS jml FROM pesanan
     WHERE created_at >= CURDATE() - INTERVAL $selisih DAY GROUP BY status"
);
while ($r = mysqli_fetch_assoc($qStatus)) {
    $statusPesanan[$r['status']] = (int)$r['jml'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analitik | RM Rajo Salero</title>
    <link rel="stylesheet" href="dashboard.css">
    <style>
        .kartu-admin { background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 4px 14px rgba(0,0,0,.06); margin-bottom: 24px; }
        .ringkasan { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
        .ringkasan .kartu-admin { margin: 0; }
        .ringkasan small { color: #806b5d; font-size: .85rem; }
        .ringkasan strong { display: block; font-family: 'Cormorant Garamond', serif; font-size: 2rem; color: #7d1f1b; margin-top: 6px; }
        .filter-periode select { padding: 10px 14px; border: 1px solid #d8c9bc; border-radius: 8px; font-family: inherit; }
        .grafik { display: flex; align-items: flex-end; gap: 6px; height: 240px; padding-top: 10px; border-bottom: 1px solid #eee2d7; }
        .grafik-kolom { flex: 1; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; height: 100%; min-width: 0; }
        .grafik-batang { display: flex; gap: 3px; align-items: flex-end; height: 100%; width: 100%; justify-content: center; }
        .batang { width: 40%; max-width: 18px; border-radius: 4px 4px 0 0; min-height: 2px; }
        .batang.kunjungan { background: #d4a13a; }
        .batang.pesanan { background: #7d1f1b; }
        .grafik-label { font-size: .7rem; color: #806b5d; margin-top: 6px; white-space: nowrap; }
        .legenda { display: flex; gap: 18px; margin-top: 12px; font-size: .85rem; color: #5a463e; }
        .legenda span::before { content: ""; display: inline-block; width: 12px; height: 12px; border-radius: 3px; margin-right: 6px; vertical-align: middle; }
        .legenda .l-kunj::before { background: #d4a13a; }
        .legenda .l-pes::before { background: #7d1f1b; }
        .grid-2 { display: grid; grid-template-columns: 1.4fr 1fr; gap: 24px; }
        table.tabel-admin { width: 100%; border-collapse: collapse; }
        table.tabel-admin th, table.tabel-admin td { text-align: left; padding: 11px 10px; border-bottom: 1px solid #eee2d7; }
        table.tabel-admin th { color: #806b5d; font-size: .8rem; text-transform: uppercase; letter-spacing: .03em; }
        .status-baris { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #eee2d7; }
        @media (max-width: 900px) { .ringkasan { grid-template-columns: 1fr 1fr; } .grid-2 { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">

    <header class="topbar">
        <div>
            <p class="breadcrumb">Admin / Analitik</p>
            <h1>Analitik & Statistik</h1>
            <p class="welcome">Pantau pengunjung, pesanan, dan produk yang paling laku.</p>
        </div>
    </header>

    <div class="filter-periode" style="margin-bottom:20px;">
        <form method="GET">
            <select name="periode" onchange="this.form.submit()">
                <option value="7" <?= $periode === 7 ? 'selected' : '' ?>>7 hari terakhir</option>
                <option value="30" <?= $periode === 30 ? 'selected' : '' ?>>30 hari terakhir</option>
                <option value="90" <?= $periode === 90 ? 'selected' : '' ?>>90 hari terakhir</option>
            </select>
        </form>
    </div>

    <div class="ringkasan">
        <div class="kartu-admin">
            <small>Pengunjung hari ini</small>
            <strong><?= number_format($pengunjungHariIni, 0, ',', '.') ?></strong>
        </div>
        <div class="kartu-admin">
            <small>Pengunjung periode ini</small>
            <strong><?= number_format($pengunjungPeriode, 0, ',', '.') ?></strong>
        </div>
        <div class="kartu-admin">
            <small>Pesanan periode ini</small>
            <strong><?= number_format($pesananPeriode, 0, ',', '.') ?></strong>
        </div>
        <div class="kartu-admin">
            <small>Omzet periode ini</small>
            <strong>Rp <?= number_format($omzetPeriode, 0, ',', '.') ?></strong>
        </div>
    </div>

    <section class="kartu-admin">
        <h2 style="margin-bottom:16px;">Rincian Omzet</h2>

        <?php foreach ($rincianOmzet as $label => $nilai): ?>
            <div class="status-baris">
                <span><?= htmlspecialchars($label) ?></span>
                <strong>Rp <?= number_format($nilai, 0, ',', '.') ?></strong>
            </div>
        <?php endforeach; ?>

        <div class="status-baris" style="border-bottom:none; margin-top:6px;">
            <span><strong>Total omzet</strong></span>
            <strong style="color:#7d1f1b;">Rp <?= number_format($omzetPeriode, 0, ',', '.') ?></strong>
        </div>

        <p style="color:#806b5d; font-size:.85rem; margin-top:12px;">
            Pesanan yang dibuat sebelum perbaikan nasi tambahan tidak menyimpan biaya nasi, jadi rincian untuk pesanan lama bisa lebih kecil dari total.
        </p>
    </section>

    <section class="kartu-admin">
        <h2 style="margin-bottom:16px;">Pengunjung & Pesanan per Hari</h2>

        <div class="grafik">
            <?php foreach ($harian as $tgl => $h): ?>
                <div class="grafik-kolom">
                    <div class="grafik-batang">
                        <div class="batang kunjungan"
                             style="height: <?= round($h['kunjungan'] / $maksGrafik * 100) ?>%;"
                             title="Pengunjung: <?= $h['kunjungan'] ?>"></div>
                        <div class="batang pesanan"
                             style="height: <?= round($h['pesanan'] / $maksGrafik * 100) ?>%;"
                             title="Pesanan: <?= $h['pesanan'] ?>"></div>
                    </div>
                    <div class="grafik-label"><?= date('d/m', strtotime($tgl)) ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="legenda">
            <span class="l-kunj">Pengunjung</span>
            <span class="l-pes">Pesanan</span>
        </div>
    </section>

    <div class="grid-2">

        <section class="kartu-admin">
            <h2 style="margin-bottom:16px;">Produk Terlaris</h2>

            <table class="tabel-admin">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Menu</th>
                        <th>Terjual</th>
                        <th>Omzet</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; ?>
                    <?php if ($qTerlaris && mysqli_num_rows($qTerlaris) > 0): ?>
                        <?php while ($t = mysqli_fetch_assoc($qTerlaris)): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($t['nama_menu']) ?></td>
                                <td><?= (int)$t['jml'] ?> porsi</td>
                                <td>Rp <?= number_format($t['omzet'], 0, ',', '.') ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4">Belum ada penjualan pada periode ini.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <section class="kartu-admin">
            <h2 style="margin-bottom:16px;">Status Pesanan</h2>

            <?php foreach ($statusPesanan as $nama => $jml): ?>
                <div class="status-baris">
                    <span><?= htmlspecialchars($nama) ?></span>
                    <strong><?= $jml ?></strong>
                </div>
            <?php endforeach; ?>
        </section>

    </div>

</main>

</body>
</html>