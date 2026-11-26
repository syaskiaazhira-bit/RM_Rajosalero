<?php
session_start();
$judul = "Wishlist";
require_once __DIR__ . '/admin/database.php';
require_once __DIR__ . '/includes/header.php';

$pelangganId = $_SESSION['pelanggan_id'] ?? null;
?>

<h1>Wishlist</h1>
<p class="subjudul">Menu yang Anda simpan untuk dipesan nanti.</p>

<?php if (!$pelangganId): ?>
    <div class="kartu">
        <p>Silakan masuk terlebih dahulu untuk melihat wishlist Anda.</p>
        <a href="login_pelanggan.php" class="btn-maps">Masuk</a>
    </div>
<?php else:
    $stmt = mysqli_prepare($conn,
        "SELECT m.id, m.nama_menu, m.harga
         FROM wishlist w
         JOIN menu m ON m.id = w.menu_id
         WHERE w.pelanggan_id = ? AND m.status = 'aktif'
         ORDER BY w.created_at DESC"
    );
    mysqli_stmt_bind_param($stmt, "i", $pelangganId);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    $adaItem = false;
?>
    <?php while ($item = mysqli_fetch_assoc($hasil)): $adaItem = true; ?>
        <div class="kartu wishlist-item">
            <div>
                <strong><?= htmlspecialchars($item['nama_menu']) ?></strong><br>
                Rp <?= number_format($item['harga'], 0, ',', '.') ?>
            </div>
            <form action="wishlist_proses.php" method="POST">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                <button type="submit" class="btn-hapus">Hapus</button>
            </form>
        </div>
    <?php endwhile; ?>
    <?php mysqli_stmt_close($stmt); ?>

    <?php if (!$adaItem): ?>
        <div class="kartu">
            <p>Belum ada menu yang disimpan.</p>
            <a href="index.php#kategori" class="btn-maps">Lihat Menu</a>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>