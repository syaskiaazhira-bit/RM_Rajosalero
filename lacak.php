<?php
session_start();
$judul = "Lacak Pesanan";
require_once __DIR__ . '/admin/database.php';
require_once __DIR__ . '/includes/header.php';

$pesanError = "";
$pesanan = null;
$items = [];
$idInput = "";
$hpInput = "";

$keterangan = [
    'Menunggu'   => 'Pesanan Anda sudah kami terima dan sedang menunggu konfirmasi.',
    'Diproses'   => 'Pesanan Anda sedang kami siapkan.',
    'Selesai'    => 'Pesanan Anda sudah selesai. Terima kasih sudah memesan!',
    'Dibatalkan' => 'Pesanan ini dibatalkan. Hubungi kami jika ada pertanyaan.'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idInput = trim($_POST['id_pesanan'] ?? '');
    $hpInput = trim($_POST['nomor_hp'] ?? '');

    // Pesanan hanya ditampilkan jika nomor pesanan DAN nomor HP cocok
    $stmt = mysqli_prepare($conn,
        "SELECT id, total_harga, status, metode_pembayaran, created_at
         FROM pesanan WHERE id = ? AND nomor_hp = ?"
    );
    $idInt = (int)$idInput;
    mysqli_stmt_bind_param($stmt, "is", $idInt, $hpInput);
    mysqli_stmt_execute($stmt);
    $pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$pesanan) {
        $pesanError = "Pesanan tidak ditemukan. Periksa kembali nomor pesanan dan nomor HP Anda.";
    } else {
        $stmtD = mysqli_prepare($conn,
            "SELECT nama_menu, jumlah, subtotal FROM detail_pesanan WHERE pesanan_id = ?"
        );
        mysqli_stmt_bind_param($stmtD, "i", $pesanan['id']);
        mysqli_stmt_execute($stmtD);
        $detail = mysqli_stmt_get_result($stmtD);
        while ($d = mysqli_fetch_assoc($detail)) {
            $items[] = $d;
        }
        mysqli_stmt_close($stmtD);
    }
}
?>

<h1>Lacak Pesanan</h1>
<p class="subjudul">Masukkan nomor pesanan dan nomor HP yang Anda gunakan saat memesan.</p>

<?php if ($pesanError !== ""): ?>
    <div class="alert alert-error"><?= htmlspecialchars($pesanError) ?></div>
<?php endif; ?>

<div class="kartu" style="max-width:520px;">
    <form class="form-kontak" method="POST" action="lacak.php">
        <label for="id_pesanan">Nomor Pesanan</label>
        <input type="text" id="id_pesanan" name="id_pesanan" required maxlength="10" value="<?= htmlspecialchars($idInput) ?>">

        <label for="nomor_hp">Nomor HP</label>
        <input type="text" id="nomor_hp" name="nomor_hp" required maxlength="20" value="<?= htmlspecialchars($hpInput) ?>">

        <button type="submit">Lacak</button>
    </form>
</div>

<?php if ($pesanan): ?>
    <div class="kartu riwayat-card" style="margin-top:28px;">
        <div class="riwayat-head">
            <strong>Pesanan #<?= (int)$pesanan['id'] ?></strong>
            <span class="status-badge status-<?= strtolower($pesanan['status']) ?>"><?= htmlspecialchars($pesanan['status']) ?></span>
        </div>
        <p><?= htmlspecialchars($keterangan[$pesanan['status']] ?? '') ?></p>
        <small><?= date('d M Y, H:i', strtotime($pesanan['created_at'])) ?></small>

        <ul class="riwayat-items">
            <?php foreach ($items as $it): ?>
                <li>
                    <?= htmlspecialchars($it['nama_menu']) ?> × <?= (int)$it['jumlah'] ?>
                    <span>Rp <?= number_format($it['subtotal'], 0, ',', '.') ?></span>
                </li>
            <?php endforeach; ?>
        </ul>

        <p>
            <strong>Total: Rp <?= number_format($pesanan['total_harga'], 0, ',', '.') ?></strong>
            &nbsp;·&nbsp; Pembayaran: <?= htmlspecialchars($pesanan['metode_pembayaran']) ?>
        </p>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>