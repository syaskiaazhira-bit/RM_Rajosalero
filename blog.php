<?php
$judul = "Blog & Berita";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/admin/database.php';

$hasil = mysqli_query(
    $conn,
    "SELECT judul, ringkasan, isi, tanggal FROM artikel
     WHERE status = 'tampil'
     ORDER BY tanggal DESC"
);
?>

<h1>Blog & Berita</h1>
<p class="subjudul">Artikel dan kabar terbaru dari RM Rajo Salero.</p>

<?php if ($hasil && mysqli_num_rows($hasil) > 0): ?>
    <?php while ($a = mysqli_fetch_assoc($hasil)): ?>
        <article class="kartu artikel">
            <small><?= date('d M Y', strtotime($a['tanggal'])) ?></small>
            <h2><?= htmlspecialchars($a['judul']) ?></h2>
            <p><em><?= htmlspecialchars($a['ringkasan']) ?></em></p>
            <p><?= nl2br(htmlspecialchars($a['isi'])) ?></p>
        </article>
    <?php endwhile; ?>
<?php else: ?>
    <div class="kartu">
        <p>Belum ada artikel. Nantikan kabar terbaru dari kami.</p>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>