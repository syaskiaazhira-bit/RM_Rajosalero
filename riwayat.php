<?php
session_start();
$judul = "Riwayat Pesanan";
require_once __DIR__ . '/admin/database.php';

$pelangganId = $_SESSION['pelanggan_id'] ?? null;

$pesanSukses = "";
if (isset($_GET['status'])) {
    if ($_GET['status'] === 'diajukan') {
        $pesanSukses = "Pengajuan Anda sudah terkirim. Pantau statusnya di halaman ini.";
    } elseif ($_GET['status'] === 'sudah_ada') {
        $pesanSukses = "Pesanan ini sudah pernah diajukan.";
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<h1>Riwayat Pesanan</h1>
<p class="subjudul">Daftar pesanan yang pernah Anda buat.</p>

<?php if ($pesanSukses !== ""): ?>
    <div class="alert alert-sukses"><?= htmlspecialchars($pesanSukses) ?></div>
<?php endif; ?>

<?php if (!$pelangganId): ?>
    <div class="kartu">
        <p>Silakan masuk terlebih dahulu untuk melihat riwayat pesanan Anda.</p>
        <a href="login_pelanggan.php" class="btn-maps">Masuk</a>
    </div>
<?php else:
    $stmt = mysqli_prepare($conn,
        "SELECT id, total_harga, status, metode_pembayaran, created_at
         FROM pesanan WHERE pelanggan_id = ? ORDER BY id DESC"
    );
    mysqli_stmt_bind_param($stmt, "i", $pelangganId);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    $daftarPesanan = [];
    while ($r = mysqli_fetch_assoc($hasil)) {
        $daftarPesanan[] = $r;
    }
    mysqli_stmt_close($stmt);
?>
    <?php if (empty($daftarPesanan)): ?>
        <div class="kartu">
            <p>Anda belum pernah membuat pesanan.</p>
            <a href="index.php#kategori" class="btn-maps">Lihat Menu</a>
        </div>
    <?php endif; ?>

    <?php foreach ($daftarPesanan as $p):
        $stmtD = mysqli_prepare($conn,
            "SELECT nama_menu, harga, jumlah, subtotal FROM detail_pesanan WHERE pesanan_id = ?"
        );
        mysqli_stmt_bind_param($stmtD, "i", $p['id']);
        mysqli_stmt_execute($stmtD);
        $detail = mysqli_stmt_get_result($stmtD);
        $items = [];
        while ($d = mysqli_fetch_assoc($detail)) {
            $items[] = $d;
        }
        mysqli_stmt_close($stmtD);

        // Pengajuan pengembalian/penukaran untuk pesanan ini (jika ada)
        $stmtG = mysqli_prepare($conn,
            "SELECT jenis, status, catatan_admin FROM pengembalian WHERE pesanan_id = ? ORDER BY id DESC LIMIT 1"
        );
        mysqli_stmt_bind_param($stmtG, "i", $p['id']);
        mysqli_stmt_execute($stmtG);
        $pengajuan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtG));
        mysqli_stmt_close($stmtG);
    ?>
        <div class="kartu riwayat-card">
            <div class="riwayat-head">
                <strong>Pesanan #<?= (int)$p['id'] ?></strong>
                <span class="status-badge status-<?= strtolower($p['status']) ?>"><?= htmlspecialchars($p['status']) ?></span>
            </div>
            <small><?= date('d M Y, H:i', strtotime($p['created_at'])) ?></small>

            <ul class="riwayat-items">
                <?php foreach ($items as $it): ?>
                    <li>
                        <?= htmlspecialchars($it['nama_menu']) ?> × <?= (int)$it['jumlah'] ?>
                        <span>Rp <?= number_format($it['subtotal'], 0, ',', '.') ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <p>
                <strong>Total: Rp <?= number_format($p['total_harga'], 0, ',', '.') ?></strong>
                &nbsp;·&nbsp; Pembayaran: <?= htmlspecialchars($p['metode_pembayaran']) ?>
            </p>

            <?php
            $bisaAjukan = $p['status'] === 'Selesai'
                && (!$pengajuan || in_array($pengajuan['status'], ['Selesai', 'Ditolak']));
            $jenisTeks = ($pengajuan && $pengajuan['jenis'] === 'penukaran') ? 'penukaran' : 'pengembalian';
            ?>

            <?php if ($pengajuan): ?>
                <div class="pengajuan-info">
                    <strong>Pengajuan <?= $jenisTeks ?>:</strong>
                    <span class="status-badge status-<?= strtolower($pengajuan['status']) ?>"><?= htmlspecialchars($pengajuan['status']) ?></span>

                    <p style="margin:8px 0 0;">
                        <?php if ($pengajuan['status'] === 'Diajukan'): ?>
                            Pengajuan Anda sedang ditinjau admin.
                        <?php elseif ($pengajuan['status'] === 'Disetujui'): ?>
                            Pengajuan disetujui. Silakan tunggu proses penyelesaian dari kasir.
                        <?php elseif ($pengajuan['status'] === 'Selesai'): ?>
                            Pengajuan ini sudah selesai diproses.
                        <?php elseif ($pengajuan['status'] === 'Ditolak'): ?>
                            Pengajuan ini ditolak.
                        <?php endif; ?>
                    </p>

                    <?php if (!empty($pengajuan['catatan_admin'])): ?>
                        <p style="margin:6px 0 0;">Catatan admin: <?= htmlspecialchars($pengajuan['catatan_admin']) ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($bisaAjukan): ?>
                <a href="pengembalian_ajukan.php?pesanan=<?= (int)$p['id'] ?>" class="btn-maps" style="margin-top:12px;">
                    <?= $pengajuan ? 'Ajukan Lagi' : 'Ajukan Pengembalian / Penukaran' ?>
                </a>
            <?php elseif (!$pengajuan && $p['status'] !== 'Selesai'): ?>
                <p class="teks-info" style="margin-top:12px;">Pengembalian atau penukaran bisa diajukan setelah pesanan selesai.</p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>