<?php
session_start();
$judul = "Masuk";
require_once __DIR__ . '/admin/database.php';

$pesanError = "";
$hp = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hp   = trim($_POST['nomor_hp'] ?? '');
    $pass = $_POST['password'] ?? '';

    $stmt = mysqli_prepare($conn, "SELECT id, nama, password FROM pelanggan WHERE nomor_hp = ?");
    mysqli_stmt_bind_param($stmt, "s", $hp);
    mysqli_stmt_execute($stmt);
    $pelanggan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($pelanggan && password_verify($pass, $pelanggan['password'])) {
        session_regenerate_id(true);
        $_SESSION['pelanggan_id']   = (int)$pelanggan['id'];
        $_SESSION['pelanggan_nama'] = $pelanggan['nama'];
        header("Location: index.php");
        exit;
    }

    $pesanError = "Nomor HP atau password salah.";
}

require_once __DIR__ . '/includes/header.php';
?>

<h1>Masuk</h1>
<p class="subjudul">Masuk untuk melihat wishlist dan riwayat pesanan Anda.</p>

<?php if ($pesanError !== ""): ?>
    <div class="alert alert-error"><?= htmlspecialchars($pesanError) ?></div>
<?php endif; ?>

<div class="kartu" style="max-width:520px;">
    <form class="form-kontak" method="POST" action="login_pelanggan.php">
        <label for="nomor_hp">Nomor HP</label>
        <input type="text" id="nomor_hp" name="nomor_hp" required maxlength="20" value="<?= htmlspecialchars($hp) ?>">

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>

        <button type="submit">Masuk</button>
    </form>

    <p style="margin-top:18px;">Belum punya akun? <a href="daftar.php" style="color:#7d1f1b;font-weight:600;">Daftar di sini</a></p>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>