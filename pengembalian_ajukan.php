<?php
session_start();
require_once __DIR__ . '/admin/database.php';

$pelangganId = $_SESSION['pelanggan_id'] ?? null;
if (!$pelangganId) {
    header("Location: login_pelanggan.php");
    exit;
}

$pesananId = (int)($_POST['pesanan_id'] ?? $_GET['pesanan'] ?? 0);

// Pesanan harus milik pelanggan ini dan sudah selesai
$stmt = mysqli_prepare($conn, "SELECT id, status FROM pesanan WHERE id = ? AND pelanggan_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $pesananId, $pelangganId);
mysqli_stmt_execute($stmt);
$pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$pesanan || $pesanan['status'] !== 'Selesai') {
    header("Location: riwayat.php");
    exit;
}

// Pengajuan baru hanya boleh jika pengajuan terakhir sudah Selesai atau Ditolak
$cek = mysqli_prepare($conn, "SELECT status FROM pengembalian WHERE pesanan_id = ? ORDER BY id DESC LIMIT 1");
mysqli_stmt_bind_param($cek, "i", $pesananId);
mysqli_stmt_execute($cek);
$terakhir = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));
mysqli_stmt_close($cek);
$sudahAda = $terakhir && !in_array($terakhir['status'], ['Selesai', 'Ditolak']);

if ($sudahAda) {
    header("Location: riwayat.php?status=sudah_ada");
    exit;
}

$pesanError = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis  = ($_POST['jenis'] ?? '') === 'penukaran' ? 'penukaran' : 'pengembalian';
    $alasan = trim($_POST['alasan'] ?? '');

    if ($alasan === '') {
        $pesanError = "Mohon tuliskan alasan pengajuan.";
    } else {
        $ins = mysqli_prepare($conn,
            "INSERT INTO pengembalian (pesanan_id, pelanggan_id, jenis, alasan) VALUES (?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($ins, "iiss", $pesananId, $pelangganId, $jenis, $alasan);
        mysqli_stmt_execute($ins);
        mysqli_stmt_close($ins);

        header("Location: riwayat.php?status=diajukan");
        exit;
    }
}

$judul = "Ajukan Pengembalian";
require_once __DIR__ . '/includes/header.php';
?>

<h1>Ajukan Pengembalian</h1>
<p class="subjudul">Pesanan #<?= $pesananId ?></p>

<?php if ($pesanError !== ""): ?>
    <div class="alert alert-error"><?= htmlspecialchars($pesanError) ?></div>
<?php endif; ?>

<div class="kartu" style="max-width:560px;">
    <form class="form-kontak" method="POST" action="pengembalian_ajukan.php">
        <input type="hidden" name="pesanan_id" value="<?= $pesananId ?>">

        <label for="jenis">Jenis Pengajuan</label>
        <select id="jenis" name="jenis" required>
            <option value="pengembalian">Pengembalian (uang kembali)</option>
            <option value="penukaran">Penukaran (ganti menu)</option>
        </select>

        <label for="alasan">Alasan</label>
        <textarea id="alasan" name="alasan" required maxlength="500"
                  style="min-height:120px;"></textarea>

        <button type="submit">Kirim Pengajuan</button>
    </form>

    <p style="margin-top:18px;"><a href="riwayat.php" style="color:#7d1f1b;font-weight:600;">Kembali ke Riwayat</a></p>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>