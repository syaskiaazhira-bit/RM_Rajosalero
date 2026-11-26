<?php
session_start();
$judul = "Daftar Akun";
require_once __DIR__ . '/admin/database.php';

$pesanError = "";
$nama = "";
$hp = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama'] ?? '');
    $hp    = trim($_POST['nomor_hp'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if ($nama === '' || $hp === '' || strlen($pass) < 6) {
        $pesanError = "Lengkapi nama dan nomor HP, serta password minimal 6 karakter.";
    } elseif ($pass !== $pass2) {
        $pesanError = "Konfirmasi password tidak sama.";
    } else {
        $cek = mysqli_prepare($conn, "SELECT id FROM pelanggan WHERE nomor_hp = ?");
        mysqli_stmt_bind_param($cek, "s", $hp);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);
        if (mysqli_stmt_num_rows($cek) > 0) {
            $pesanError = "Nomor HP sudah terdaftar. Silakan masuk.";
        }
        mysqli_stmt_close($cek);
    }

    if ($pesanError === "") {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $ins = mysqli_prepare($conn, "INSERT INTO pelanggan (nama, nomor_hp, password) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($ins, "sss", $nama, $hp, $hash);

        if (mysqli_stmt_execute($ins)) {
            session_regenerate_id(true);
            $_SESSION['pelanggan_id']   = mysqli_insert_id($conn);
            $_SESSION['pelanggan_nama'] = $nama;
            mysqli_stmt_close($ins);
            header("Location: index.php");
            exit;
        }
        mysqli_stmt_close($ins);
        $pesanError = "Gagal mendaftar. Coba lagi.";
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<h1>Daftar Akun</h1>
<p class="subjudul">Buat akun untuk menyimpan wishlist dan melihat riwayat pesanan.</p>

<?php if ($pesanError !== ""): ?>
    <div class="alert alert-error"><?= htmlspecialchars($pesanError) ?></div>
<?php endif; ?>

<div class="kartu" style="max-width:520px;">
    <form class="form-kontak" method="POST" action="daftar.php">
        <label for="nama">Nama Lengkap</label>
        <input type="text" id="nama" name="nama" required maxlength="100" value="<?= htmlspecialchars($nama) ?>">

        <label for="nomor_hp">Nomor HP</label>
        <input type="text" id="nomor_hp" name="nomor_hp" required maxlength="20" value="<?= htmlspecialchars($hp) ?>">

        <label for="password">Password (minimal 6 karakter)</label>
        <input type="password" id="password" name="password" required minlength="6">

        <label for="password2">Ulangi Password</label>
        <input type="password" id="password2" name="password2" required minlength="6">

        <button type="submit">Daftar</button>
    </form>

    <p style="margin-top:18px;">Sudah punya akun? <a href="login_pelanggan.php" style="color:#7d1f1b;font-weight:600;">Masuk di sini</a></p>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>