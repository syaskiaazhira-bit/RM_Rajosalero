<?php
$judul = "Kontak Kami";
require_once __DIR__ . '/includes/header.php';

$status = $_GET['status'] ?? '';
$alamatMaps = $set['alamat'] !== '' ? $set['alamat'] : $set['nama_toko'];
$embedMaps = "https://www.google.com/maps?q=" . urlencode($alamatMaps) . "&output=embed";
?>

<h1>Kontak Kami</h1>
<p class="subjudul">Ada pertanyaan, saran, atau ingin memesan dalam jumlah besar? Kirim pesan kepada kami.</p>

<?php if ($status === 'sukses'): ?>
    <div class="alert alert-sukses">Terima kasih! Pesan Anda sudah kami terima.</div>
<?php elseif ($status === 'error'): ?>
    <div class="alert alert-error">Maaf, pesan gagal dikirim. Coba lagi beberapa saat.</div>
<?php elseif ($status === 'kosong'): ?>
    <div class="alert alert-error">Mohon lengkapi nama, email, dan pesan.</div>
<?php endif; ?>

<div class="kontak-grid">

    <div class="kartu info-kontak">
        <p><strong>Alamat</strong><br><?= nl2br(htmlspecialchars($set['alamat'])) ?></p>

        <?php if ($set['telepon'] !== ''): ?>
            <p><strong>Nomor Telepon</strong><br><?= htmlspecialchars($set['telepon']) ?></p>
        <?php endif; ?>

        <?php if ($set['email'] !== ''): ?>
            <p><strong>Email</strong><br><?= htmlspecialchars($set['email']) ?></p>
        <?php endif; ?>

        <?php if ($set['jam_buka'] !== ''): ?>
            <p><strong>Jam Operasional</strong><br><?= htmlspecialchars($set['jam_buka']) ?></p>
        <?php endif; ?>

        <?php if ($set['link_maps'] !== ''): ?>
            <a class="btn-maps" href="<?= htmlspecialchars($set['link_maps']) ?>" target="_blank">
                Buka di Google Maps
            </a>
        <?php endif; ?>
    </div>

    <div class="kartu">
        <form class="form-kontak" action="kontak_proses.php" method="POST">
            <label for="nama">Nama</label>
            <input type="text" id="nama" name="nama" required maxlength="100">

            <label for="email">Email</label>
            <input type="email" id="email" name="email" required maxlength="100">

            <label for="pesan">Pesan</label>
            <textarea id="pesan" name="pesan" required maxlength="1000"></textarea>

            <button type="submit">Kirim Pesan</button>
        </form>
    </div>

</div>

<div class="peta-kontak">
    <iframe
        src="<?= htmlspecialchars($embedMaps) ?>"
        loading="lazy"
        referrerpolicy="no-referrer-when-downgrade"
        title="Peta lokasi <?= htmlspecialchars($set['nama_toko']) ?>">
    </iframe>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>