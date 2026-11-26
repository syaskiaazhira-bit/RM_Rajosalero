<?php
session_start();
$judul = "Akun Saya";
require_once __DIR__ . '/admin/database.php';

$pelangganId = $_SESSION['pelanggan_id'] ?? null;
$pesanSukses = "";
$pesanError  = "";
$dataPelanggan = null;

if ($pelangganId) {

    // Proses form sebelum HTML dikirim, supaya bisa mengubah data dengan aman
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'profil') {
            $nama = trim($_POST['nama'] ?? '');

            if ($nama === '') {
                $pesanError = "Nama tidak boleh kosong.";
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE pelanggan SET nama = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "si", $nama, $pelangganId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                $_SESSION['pelanggan_nama'] = $nama;
                $pesanSukses = "Profil berhasil diperbarui.";
            }
        }

        if ($aksi === 'password') {
            $lama  = $_POST['password_lama'] ?? '';
            $baru  = $_POST['password_baru'] ?? '';
            $ulang = $_POST['password_ulang'] ?? '';

            $stmt = mysqli_prepare($conn, "SELECT password FROM pelanggan WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $pelangganId);
            mysqli_stmt_execute($stmt);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if (!$row || !password_verify($lama, $row['password'])) {
                $pesanError = "Password lama tidak sesuai.";
            } elseif (strlen($baru) < 6) {
                $pesanError = "Password baru minimal 6 karakter.";
            } elseif ($baru !== $ulang) {
                $pesanError = "Konfirmasi password baru tidak sama.";
            } else {
                $hash = password_hash($baru, PASSWORD_DEFAULT);
                $upd = mysqli_prepare($conn, "UPDATE pelanggan SET password = ? WHERE id = ?");
                mysqli_stmt_bind_param($upd, "si", $hash, $pelangganId);
                mysqli_stmt_execute($upd);
                mysqli_stmt_close($upd);

                $pesanSukses = "Password berhasil diganti.";
            }
        }
    }

    // Ambil data terbaru
    $stmt = mysqli_prepare($conn, "SELECT nama, nomor_hp, created_at FROM pelanggan WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $pelangganId);
    mysqli_stmt_execute($stmt);
    $dataPelanggan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

require_once __DIR__ . '/includes/header.php';
?>

<h1>Akun Saya</h1>
<p class="subjudul">Kelola data diri dan keamanan akun Anda.</p>

<?php if (!$pelangganId || !$dataPelanggan): ?>
    <div class="kartu">
        <p>Silakan masuk terlebih dahulu untuk membuka akun Anda.</p>
        <a href="login_pelanggan.php" class="btn-maps">Masuk</a>
    </div>
<?php else: ?>

    <?php if ($pesanSukses !== ""): ?>
        <div class="alert alert-sukses"><?= htmlspecialchars($pesanSukses) ?></div>
    <?php endif; ?>
    <?php if ($pesanError !== ""): ?>
        <div class="alert alert-error"><?= htmlspecialchars($pesanError) ?></div>
    <?php endif; ?>

    <div class="kartu" style="max-width:560px;">
        <h2>Data Diri</h2>
        <form class="form-kontak" method="POST" action="akun.php">
            <input type="hidden" name="aksi" value="profil">

            <label for="nama">Nama Lengkap</label>
            <input type="text" id="nama" name="nama" required maxlength="100"
                   value="<?= htmlspecialchars($dataPelanggan['nama']) ?>">

            <label for="nomor_hp">Nomor HP</label>
            <input type="text" id="nomor_hp" value="<?= htmlspecialchars($dataPelanggan['nomor_hp']) ?>" readonly>
            <small style="color:#806b5d;">Nomor HP tidak bisa diubah karena dipakai untuk masuk.</small>

            <button type="submit">Simpan Profil</button>
        </form>
    </div>

    <div class="kartu" style="max-width:560px; margin-top:24px;">
        <h2>Ganti Password</h2>
        <form class="form-kontak" method="POST" action="akun.php">
            <input type="hidden" name="aksi" value="password">

            <label for="password_lama">Password Lama</label>
            <input type="password" id="password_lama" name="password_lama" required>

            <label for="password_baru">Password Baru (minimal 6 karakter)</label>
            <input type="password" id="password_baru" name="password_baru" required minlength="6">

            <label for="password_ulang">Ulangi Password Baru</label>
            <input type="password" id="password_ulang" name="password_ulang" required minlength="6">

            <button type="submit">Ganti Password</button>
        </form>
    </div>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>