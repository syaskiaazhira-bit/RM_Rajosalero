<?php
$judul = "Paket Nasi Padang";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/admin/database.php';
require_once __DIR__ . '/includes/promo.php';

$persenDiskon = ambilPersenDiskon($conn);

$hasil = mysqli_query(
    $conn,
    "SELECT id, nama_menu, deskripsi, harga, gambar, kategori FROM menu
     WHERE kategori = 'Paket Nasi Padang' AND status = 'aktif'
     ORDER BY nama_menu ASC"
);
?>

<h1>Paket Nasi Padang</h1>
<p class="subjudul">Pilihan paket nasi Padang lengkap untuk menemani makanmu.</p>

<?php if ($hasil && mysqli_num_rows($hasil) > 0): ?>
    <div class="paket-grid">
        <?php while ($m = mysqli_fetch_assoc($hasil)):
            $hargaAsli  = (int)$m['harga'];
            $hargaFinal = hargaSetelahPromo($m['kategori'], $hargaAsli, $persenDiskon);
        ?>
            <div class="menu-card">
                <img
                    src="images/<?= htmlspecialchars(basename($m['gambar'])) ?>"
                    alt="<?= htmlspecialchars($m['nama_menu']) ?>"
                    class="menu-image"
                >
                <div class="menu-info">
                    <h3><?= htmlspecialchars($m['nama_menu']) ?></h3>
                    <p><?= htmlspecialchars($m['deskripsi']) ?></p>

                    <div class="menu-bottom">
                        <span class="menu-price">
                            <?php if ($hargaFinal < $hargaAsli): ?>
                                <s class="harga-coret">Rp <?= number_format($hargaAsli, 0, ',', '.') ?></s>
                            <?php endif; ?>
                            Rp <?= number_format($hargaFinal, 0, ',', '.') ?>
                        </span>

                        <div class="menu-aksi">
                            <form action="wishlist_proses.php" method="POST">
                                <input type="hidden" name="aksi" value="tambah">
                                <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                <button type="submit" class="btn-simpan">Simpan</button>
                            </form>

                            <a class="btn-pesan" href="index.php?pesan=<?= (int)$m['id'] ?>">Pesan</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="kartu">
        <p>Belum ada paket nasi Padang yang tersedia.</p>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>