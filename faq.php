<?php
$judul = "FAQ";
require_once __DIR__ . '/includes/header.php';

// Jam buka diambil dari Pengaturan Website, bukan ditulis langsung
$daftar_faq = [
    [
        "tanya" => "Bagaimana cara memesan makanan?",
        "jawab" => "Pilih menu di halaman utama, tekan tombol Pesan, lalu buka bagian Pesanan untuk checkout."
    ],
    [
        "tanya" => "Metode pembayaran apa saja yang tersedia?",
        "jawab" => "Pembayaran bisa dilakukan sesuai metode yang tertera saat checkout. Pilih salah satu sebelum mengirim pesanan."
    ],
    [
        "tanya" => "Apakah bisa mengantar makanan ke rumah?",
        "jawab" => "Ya, pilih Antar ke Rumah lalu isi alamat dan wilayah pengiriman pada form checkout. Ongkir mengikuti wilayah yang dipilih."
    ],
    [
        "tanya" => "Bagaimana cara melacak status pesanan?",
        "jawab" => "Buka menu Lacak, lalu masukkan nomor pesanan dan nomor HP yang dipakai saat memesan."
    ],
    [
        "tanya" => "Bagaimana jika ingin mengubah atau membatalkan pesanan?",
        "jawab" => "Hubungi kami secepatnya melalui halaman Kontak. Perubahan hanya bisa dilakukan selama pesanan belum diproses."
    ],
    [
        "tanya" => "Jam berapa rumah makan buka?",
        "jawab" => "Jam buka kami: " . htmlspecialchars($set['jam_buka']) . "."
    ]
];
?>

<h1>Pertanyaan yang Sering Diajukan</h1>
<p class="subjudul">Jawaban untuk pertanyaan umum seputar pemesanan dan layanan kami.</p>

<?php foreach ($daftar_faq as $faq): ?>
    <details class="faq-item">
        <summary><?= htmlspecialchars($faq['tanya']) ?></summary>
        <div class="faq-jawaban"><?= $faq['jawab'] ?></div>
    </details>
<?php endforeach; ?>

<p>Pertanyaan lain? <a href="kontak.php" style="color:#7d1f1b;font-weight:600;">Hubungi kami</a>.</p>

<?php require_once __DIR__ . '/includes/footer.php'; ?>