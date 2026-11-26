<?php
$judul = "Testimoni";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/admin/database.php';

$status = $_GET['status'] ?? '';

// Hanya testimoni yang sudah disetujui admin yang ditampilkan
$hasil = mysqli_query(
    $conn,
    "SELECT nama, isi, rating FROM testimoni
     WHERE status = 'tampil'
     ORDER BY created_at DESC"
);
?>

<h1>Testimoni Pelanggan</h1>
<p class="subjudul">Apa kata pelanggan tentang RM Rajo Salero.</p>

<?php if ($status === 'sukses'): ?>
    <div class="alert alert-sukses">Terima kasih! Testimoni Anda akan tampil setelah diperiksa admin.</div>
<?php elseif ($status === 'error'): ?>
    <div class="alert alert-error">Maaf, testimoni gagal dikirim. Coba lagi beberapa saat.</div>
<?php elseif ($status === 'kosong'): ?>
    <div class="alert alert-error">Mohon isi nama, ulasan, dan pilih rating.</div>
<?php endif; ?>

<?php if ($hasil && mysqli_num_rows($hasil) > 0): ?>
    <div class="testimoni-grid">
        <?php while ($t = mysqli_fetch_assoc($hasil)): ?>
            <div class="kartu testimoni-card">
                <div class="bintang"><?= str_repeat('★', (int)$t['rating']) ?></div>
                <p>"<?= htmlspecialchars($t['isi']) ?>"</p>
                <strong>- <?= htmlspecialchars($t['nama']) ?></strong>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="kartu">
        <p>Belum ada testimoni. Jadilah yang pertama memberi ulasan!</p>
    </div>
<?php endif; ?>

<div class="kartu" style="margin-top:40px;">
    <h2>Tulis Testimoni Anda</h2>
    <form class="form-kontak" action="testimoni_proses.php" method="POST">
        <label for="nama">Nama</label>
        <input type="text" id="nama" name="nama" required maxlength="100">

        <label for="rating">Rating</label>
        <select id="rating" name="rating" required>
            <option value="5">★★★★★ Sangat puas</option>
            <option value="4">★★★★ Puas</option>
            <option value="3">★★★ Cukup</option>
            <option value="2">★★ Kurang</option>
            <option value="1">★ Tidak puas</option>
        </select>

        <label for="isi">Ulasan</label>
        <textarea id="isi" name="isi" required maxlength="500"></textarea>

        <button type="submit">Kirim Testimoni</button>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>