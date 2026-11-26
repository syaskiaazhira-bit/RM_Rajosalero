<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "admin/database.php";
require_once __DIR__ . "/includes/pengaturan.php";
$set = ambilPengaturan($conn);
require_once __DIR__ . "/includes/kunjungan.php";
catatKunjungan($conn);
require_once __DIR__ . "/includes/promo.php";


$query = mysqli_query(
    $conn,
    "SELECT * FROM menu WHERE status='aktif'"
);


$menus = [];
$persenDiskon = ambilPersenDiskon($conn);

$daftarPengiriman = [];
$qKirim = mysqli_query($conn, "SELECT id, wilayah, biaya FROM pengiriman WHERE status = 'Aktif' ORDER BY wilayah ASC");
while ($k = mysqli_fetch_assoc($qKirim)) {
    $daftarPengiriman[] = ['id' => (int)$k['id'], 'wilayah' => $k['wilayah'], 'biaya' => (int)$k['biaya']];
}


function ikonKategori($nama) {
    $n = strtolower($nama);

    if (strpos($n, 'minuman') !== false) return '🥤';
    if (strpos($n, 'paket') !== false)   return '🍚';
    if (strpos($n, 'gulai') !== false)   return '🍲';
    if (strpos($n, 'ayam') !== false)    return '🍗';
    if (strpos($n, 'lauk') !== false)    return '🍖';

    return '🍽️';
}

$daftarKategori = [];
$qKat = mysqli_query($conn, "SELECT nama, gambar FROM kategori WHERE status = 'aktif' ORDER BY urutan ASC, nama ASC");
while ($kt = mysqli_fetch_assoc($qKat)) {
    $daftarKategori[] = $kt;
}

while($row = mysqli_fetch_assoc($query)){


    $kategori = $row['kategori'];



    $menus[] = [

        "id" => $row['id'],
        "nama" => $row['nama_menu'],
        "harga" => hargaSetelahPromo($row['kategori'], (int)$row['harga'], $persenDiskon),
        "harga_asli" => (int)$row['harga'],
        "stok" => $row['stok'] === null ? null : (int)$row['stok'],
        "kategori" => $kategori,
        "gambar" => basename($row['gambar']),
        "deskripsi" => $row['deskripsi']

    ];


}

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RM Rajo Salero</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="halaman.css">
<?php if (!empty($set['favicon'])): ?>
        <link rel="icon" href="<?= htmlspecialchars($set['favicon']) ?>">
    <?php endif; ?>
</head>

<body>

    <!-- ================= NAVBAR ================= -->

        <nav class="navbar">
        <div class="logo">
            <?php if (!empty($set['logo'])): ?>
                <img src="<?= htmlspecialchars($set['logo']) ?>" alt="<?= htmlspecialchars($set['nama_toko']) ?>" style="height:44px;">
            <?php else: ?>
                <?= htmlspecialchars($set['nama_toko']) ?>
            <?php endif; ?>
        </div>

        <div class="nav-links">
            <a href="#home" onclick="tutupPesananDashboard()">Home</a>
            <a href="#kategori" onclick="scrollToKategori(event)">Menu</a>
            <a href="#pesanan" onclick="bukaPesananSection(event)">
                Pesanan
                <span id="pesananBadge" class="pesanan-badge">0</span>
            </a>
            <a href="wishlist.php">Wishlist</a>
            <a href="lacak.php">Lacak</a>
            <?php if (isset($_SESSION['pelanggan_id'])): ?>
                <a href="riwayat.php">Riwayat</a>
                <a href="akun.php">Akun</a>
                <a href="logout_pelanggan.php">Keluar</a>
            <?php else: ?>
                <a href="login_pelanggan.php">Masuk</a>
            <?php endif; ?>
            <a href="tentang.php">Tentang</a>
            <a href="kontak.php">Kontak</a>
        </div>
    </nav>


        <?php
    // ===== AMBIL PROMO AKTIF (untuk slide pertama) =====
    $qPromo = mysqli_query(
        $conn,
        "SELECT nama_promo, deskripsi, potongan FROM promo
         WHERE status = 'aktif' AND berlaku_sampai >= CURDATE()
         ORDER BY berlaku_sampai ASC LIMIT 1"
    );
    $promoAktif = $qPromo ? mysqli_fetch_assoc($qPromo) : null;

    // ===== DAFTAR SLIDE (urutan = urutan tampil) =====
    $slides = [
        [
            "bg"     => "banner1.jpg",
            "judul"  => "Selamat Datang di <span>RM Rajo Salero</span>",
            "isi"    => "Nikmati cita rasa masakan khas Minang dengan pilihan menu yang lengkap dan menggugah selera.",
            "tombol" => "Lihat Kategori Menu",
            "aksi"   => "scrollToKategori()"
        ],
        [
            "bg"     => "banner2.jpg",
            "judul"  => $promoAktif ? htmlspecialchars($promoAktif['nama_promo']) : "Promo Spesial",
            "isi"    => $promoAktif
                        ? "Diskon " . (int)$promoAktif['potongan'] . "%. " . htmlspecialchars($promoAktif['deskripsi'])
                        : "Nantikan promo menarik dari kami.",
            "tombol" => "Lihat Promo",
            "aksi"   => "tampilkanPromo()"
        ],
        [
            "bg"     => "banner3.jpg",
            "judul"  => "Cita Rasa Khas Minang",
            "isi"    => "Lengkapi hidangan dengan paket nasi Padang yang praktis dan lezat.",
            "tombol" => "Lihat Menu Favorit",
            "aksi"   => "document.querySelector('.favorit-section').scrollIntoView({behavior: 'smooth', block: 'start'})"
        ]
    ];

    $jumlahSlide = count($slides);

    // Fungsi untuk menampilkan satu slide (clone = salinan untuk efek looping)
    function tampilkanSlide($s, $clone = false) {
        $kelas = $clone ? "slide slide-clone" : "slide";
        echo '<div class="' . $kelas . '" style="background-image: url(\'images/' . $s['bg'] . '\');">';
        echo '<div class="slide-overlay"></div>';
        echo '<div class="slide-content">';
        echo '<h1>' . $s['judul'] . '</h1>';
        echo '<p>' . $s['isi'] . '</p>';
        echo '<button onclick="' . $s['aksi'] . '">' . $s['tombol'] . '</button>';
        echo '</div></div>';
    }
    ?>

    <section class="hero" id="home">

        <div class="slider">

            <div class="slider-track">
                <?php
                tampilkanSlide($slides[$jumlahSlide - 1], true); // clone slide terakhir
                foreach ($slides as $s) {
                    tampilkanSlide($s);
                }
                tampilkanSlide($slides[0], true); // clone slide pertama
                ?>
            </div>

            <button class="slider-arrow prev" onclick="ubahSlide(-1)">
                &#10094;
            </button>

            <button class="slider-arrow next" onclick="ubahSlide(1)">
                &#10095;
            </button>

            <div class="slider-dots">
                <?php for ($i = 0; $i < $jumlahSlide; $i++): ?>
                    <span class="dot<?= $i === 0 ? ' active' : '' ?>" onclick="keSlide(<?= $i ?>)"></span>
                <?php endfor; ?>
            </div>

        </div>

    </section>

<!-- ================= PROMO SPESIAL ================= -->

    <?php
    $qPromoList = mysqli_query(
        $conn,
        "SELECT nama_promo, deskripsi, potongan, berlaku_sampai FROM promo
         WHERE status = 'aktif' AND berlaku_sampai >= CURDATE()
         ORDER BY berlaku_sampai ASC"
    );
    ?>

    <section class="section promo-section" id="promo" style="display: none;">

        <div class="section-heading">
            <h2>Promo Spesial</h2>
            <p>Promo yang sedang berlaku di RM Rajo Salero.</p>
        </div>

        <div class="promo-home-grid">
            <?php if ($qPromoList && mysqli_num_rows($qPromoList) > 0): ?>
                <?php while ($p = mysqli_fetch_assoc($qPromoList)): ?>
                    <div class="promo-home-card">
                        <span class="promo-home-badge">Diskon <?= (int)$p['potongan'] ?>%</span>
                        <h3><?= htmlspecialchars($p['nama_promo']) ?></h3>
                        <p><?= htmlspecialchars($p['deskripsi']) ?></p>
                        <small>Berlaku sampai <?= date('d M Y', strtotime($p['berlaku_sampai'])) ?></small>
                        <div>
                            <a class="btn-maps" href="paket.php">Pesan Paket</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="promo-home-card">
                    <h3>Nantikan Promo Menarik</h3>
                    <p>Belum ada promo yang berlaku saat ini. Pantau terus halaman ini ya.</p>
                </div>
            <?php endif; ?>
        </div>

    </section>

<!-- ================= KATEGORI ================= -->

    <section class="section kategori-section" id="kategori">

        <div class="section-heading">
            <h2>Kategori Menu</h2>
            <p>Pilih kategori makanan yang ingin kamu lihat</p>
        </div>


        <div class="kategori-grid">

            <?php foreach ($daftarKategori as $k): ?>
                <div
                    class="kategori-card"
                    style="<?= !empty($k['gambar'])
                        ? "background-image: url('" . htmlspecialchars($k['gambar']) . "');"
                        : "background: linear-gradient(135deg, #7d1f1b, #9d2824);" ?>"
                    onclick="tampilkanKategori(<?= htmlspecialchars(json_encode($k['nama']), ENT_QUOTES) ?>)"
                >
                    <div class="kategori-overlay"></div>

                    <div class="kategori-content">
                        <div class="kategori-icon"><?= ikonKategori($k['nama']) ?></div>
                        <h3><?= htmlspecialchars($k['nama']) ?></h3>
                    </div>
                </div>
            <?php endforeach; ?>

        </div>

    </section>


    <!-- ================= HASIL KATEGORI ================= -->

    <section class="section hasil-section" id="hasilKategori" style="display: none;">

        <div class="section-heading">
            <h2 id="judulKategori">Menu Pilihan</h2>
            <p id="deskripsiKategori">
                Pilih kategori di atas untuk melihat menu.
            </p>
        </div>

        <div class="menu-grid" id="menuKategori"></div>

    </section>


    <!-- ================= FAVORIT ================= -->

    <section class="section favorit-section">

        <div class="section-heading">
            <h2>Menu Favorit</h2>
            <p>Beberapa menu yang paling cocok buat kamu coba</p>
        </div>

        <div class="menu-grid" id="menuFavorit"></div>

    </section>


    <!-- ================= TENTANG ================= -->

    <section class="section tentang-section" id="tentang">

        <div class="section-heading">
            <h2>Tentang RM Rajo Salero</h2>
        </div>

        <div class="tentang-content">

            <p>
                RM Rajo Salero merupakan rumah makan yang menyajikan
                berbagai hidangan khas Minang. Mulai dari rendang,
                ayam, gulai, lauk tambahan, hingga minuman yang cocok
                untuk menemani makanan.
            </p>

            <p>
                Kami menghadirkan pilihan menu yang beragam dengan
                cita rasa khas masakan Padang.
            </p>

        </div>

    </section>



    <!-- ================= DASHBOARD PESANAN ================= -->

    <section class="pesanan-dashboard" id="pesanan" aria-hidden="true" onclick="if(event.target === this) tutupPesananDashboard()">

        <div class="pesanan-dashboard-inner">

            <div class="pesanan-dashboard-heading">
                <div>
                    <span class="dashboard-eyebrow">CHECKOUT</span>
                    <h2>Pesanan Kamu</h2>
                    <p>Periksa kembali menu yang kamu pilih sebelum melanjutkan.</p>
                </div>
                <button type="button" class="dashboard-back" onclick="tutupPesananDashboard()">
                    Kembali ke Menu
                </button>
            </div>

            <div class="pesanan-checkout">

                <div class="pesanan-items-column">

                    <div class="pesanan-items-heading">
                        <h3>Menu Pesanan</h3>
                        <span>Pesanan kamu</span>
                    </div>

                    <div id="daftarPesanan">
                        <div class="pesanan-kosong">
                            <div class="pesanan-kosong-icon">🍽️</div>
                            <h3>Belum Ada Pesanan</h3>
                            <p>Pilih menu terlebih dahulu untuk menambahkannya ke pesanan.</p>
                        </div>
                    </div>

                </div>

                <aside class="pesanan-summary-card">

                    <div class="summary-card-heading">
                        <span class="summary-eyebrow">CHECKOUT</span>
                        <h3>Ringkasan Pesanan</h3>
                    </div>

                    <div class="summary-items" id="ringkasanPesanan">
                        <div class="summary-empty">Belum ada item.</div>
                    </div>

                    <div class="pesanan-extra-options">

                        <div class="checkout-option">
                            <div class="checkout-option-label">
                                <strong>Tambahan Nasi</strong>
                                <small>Rp5.000 / porsi</small>
                            </div>

                            <div class="rice-control">
                                <button type="button" onclick="ubahNasi(-1)" aria-label="Kurangi nasi">−</button>
                                <span id="jumlahNasi">0</span>
                                <button type="button" onclick="ubahNasi(1)" aria-label="Tambah nasi">+</button>
                            </div>
                        </div>

                        <div class="checkout-option sambal-checkout-option">
                            <div class="checkout-option-label">
                                <strong>Sambal Gratis</strong>
                                <small>Pilih salah satu</small>
                            </div>

                            <div class="sambal-options">
                                <label class="sambal-option">
                                    <input type="radio" name="sambalDashboard" value="Tanpa Sambal" checked onchange="pilihSambal(this.value)">
                                    <span>Tanpa</span>
                                </label>
                                <label class="sambal-option">
                                    <input type="radio" name="sambalDashboard" value="Sambal Matah" onchange="pilihSambal(this.value)">
                                    <span>Matah</span>
                                </label>
                                <label class="sambal-option">
                                    <input type="radio" name="sambalDashboard" value="Sambal Ijo" onchange="pilihSambal(this.value)">
                                    <span>Ijo</span>
                                </label>
                                <label class="sambal-option">
                                    <input type="radio" name="sambalDashboard" value="Sambal Merah" onchange="pilihSambal(this.value)">
                                    <span>Merah</span>
                                </label>
                            </div>
                        </div>

                    </div>

                    <div class="summary-divider"></div>

                    <div class="summary-money-row">
                        <span>Subtotal</span>
                        <strong id="summarySubtotal">Rp0</strong>
                    </div>

                    <div class="summary-money-row">
                        <span>Nasi tambahan</span>
                        <strong id="summaryNasi">Rp0</strong>
                    </div>

                    <div class="summary-money-row">
                        <span>Sambal</span>
                        <strong id="summarySambal">Gratis</strong>
                    </div>

                    <div class="summary-money-row">
                        <span>Ongkir</span>
                        <strong id="summaryOngkir">Pilih wilayah</strong>
                    </div>

                    <div class="summary-total-row">
                        <span>Total</span>
                        <strong id="totalHarga">Rp0</strong>
                    </div>

                    <button type="button" class="btn-lanjut-pembayaran" onclick="bukaPembayaran()">
                        Lanjut ke Pembayaran
                    </button>

                </aside>

            </div>

        </div>

    </section>


    <!-- ================= FOOTER ================= -->

           <footer class="halaman-footer">
        <div class="footer-links">
            <a href="tentang.php">Tentang Kami</a>
            <a href="kontak.php">Kontak Kami</a>
            <a href="blog.php">Blog</a>
            <a href="testimoni.php">Testimoni</a>
            <a href="faq.php">FAQ</a>
            <a href="syarat.php">Syarat &amp; Ketentuan</a>
            <a href="privasi.php">Kebijakan Privasi</a>
        </div>
        <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($set['nama_toko']) ?>. Hak cipta dilindungi.</p>
    </footer>


    <!-- ================= MODAL PEMBAYARAN ================= -->

    <div class="payment-modal" id="paymentModal" aria-hidden="true">

        <div class="payment-card">

            <button type="button" class="payment-close" onclick="tutupPembayaran()" aria-label="Tutup pembayaran">
                ×
            </button>

            <div class="payment-card-header">
                <span class="payment-eyebrow">CHECKOUT</span>
                <h2>Pembayaran</h2>
                <p>Pilih metode pembayaran untuk menyelesaikan pesanan kamu.</p>
            </div>

            <div class="payment-total-preview">
                <span>Total yang harus dibayar</span>
                <strong id="paymentTotal">Rp0</strong>
            </div>

            <div class="payment-methods">

                <button type="button" class="payment-method active" data-payment="QRIS" onclick="pilihPembayaran('QRIS')">
                    <span class="payment-method-icon">▦</span>
                    <span>
                        <strong>QRIS</strong>
                        <small>Bayar dengan QRIS</small>
                    </span>
                    <span class="payment-radio"></span>
                </button>

                <button type="button" class="payment-method" data-payment="Transfer Bank" onclick="pilihPembayaran('Transfer Bank')">
                    <span class="payment-method-icon">▤</span>
                    <span>
                        <strong>Transfer Bank</strong>
                        <small>Transfer melalui rekening</small>
                    </span>
                    <span class="payment-radio"></span>
                </button>

                <button type="button" class="payment-method" data-payment="Cash" onclick="pilihPembayaran('Cash')">
                    <span class="payment-method-icon">Rp</span>
                    <span>
                        <strong>Cash</strong>
                        <small>Bayar langsung di kasir</small>
                    </span>
                    <span class="payment-radio"></span>
                </button>

            </div>
            <div class="customer-form">

    <h3>Data Pemesan</h3>

    <div class="form-group">

        <label>Jenis Pesanan</label>

        <div class="jenis-pilihan">
            <label class="jenis-opsi">
                <input type="radio" name="jenisPesanan" value="antar" checked onchange="ubahJenisPesanan()">
                Antar ke Rumah
            </label>
            <label class="jenis-opsi">
                <input type="radio" name="jenisPesanan" value="makan_di_tempat" onchange="ubahJenisPesanan()">
                Makan di Tempat
            </label>
        </div>

    </div>

    <div class="form-group">

        <label>Nama Pelanggan</label>

        <input 
        type="text"
        id="namaPelanggan"
        placeholder="Masukkan nama">

    </div>


    <div class="form-group">

        <label>Nomor HP</label>

        <input 
        type="text"
        id="nomorHp"
        placeholder="08xxxxxxxx">

    </div>


    <div class="form-group">

        <label>Alamat</label>

        <textarea
        id="alamatPelanggan"
        placeholder="Alamat pelanggan"></textarea>

    </div>


    <div class="form-group">

        <label>Wilayah Pengiriman</label>

        <select id="wilayahPengiriman" onchange="updateOngkir()">
            <option value="">-- Pilih wilayah --</option>
            <?php foreach ($daftarPengiriman as $w): ?>
                <option value="<?= (int)$w['id'] ?>">
                    <?= htmlspecialchars($w['wilayah']) ?> (Rp <?= number_format($w['biaya'], 0, ',', '.') ?>)
                </option>
            <?php endforeach; ?>
        </select>

    </div>

</div>
            <button type="button" class="btn-konfirmasi-pesanan" onclick="konfirmasiPesanan()">
                Konfirmasi Pesanan
            </button>

        </div>

    </div>


    <!-- ================= MODAL PESAN ================= -->

    <div class="modal" id="modalPesan">

        <div class="modal-box">

            <button class="modal-close" onclick="tutupModal()">
                ×
            </button>

            <img
                id="modalImage"
                src=""
                alt=""
                class="modal-image"
            >

            <div class="modal-body">

                <h2 id="modalNama"></h2>

                <div class="modal-harga" id="modalHarga"></div>

                <p id="modalDeskripsi"></p>


                <div class="jumlah">

                    <button onclick="ubahJumlah(-1)">
                        −
                    </button>

                    <span id="modalJumlah">
                        1
                    </span>

                    <button onclick="ubahJumlah(1)">
                        +
                    </button>

                </div>


                <div class="modal-subtotal">

                    Subtotal:
                    <strong id="modalSubtotal">
                        Rp0
                    </strong>

                </div>


                <button
                    class="btn-tambah"
                    onclick="tambahKePesanan()"
                >
                    Tambah ke Pesanan
                </button>

            </div>

        </div>

    </div>


    <!-- ================= JAVASCRIPT ================= -->

    <script>

        const menu = <?= json_encode($menus); ?>;


        /* =========================
           VARIABEL
        ========================= */

        let menuDipilih = null;
        let jumlahMenu = 1;

        let pesanan = [];
        let jumlahNasi = 0;
        let sambalPilihan = "Tanpa Sambal";
        let metodePembayaran = "QRIS";


        /* =========================
           FORMAT RUPIAH
        ========================= */

        function formatRupiah(angka) {

            return new Intl.NumberFormat("id-ID", {
                style: "currency",
                currency: "IDR",
                maximumFractionDigits: 0
            }).format(angka);

        }


                /* =========================
           PROMO
        ========================= */

        function tampilkanPromo() {
            const promo = document.getElementById("promo");

            promo.style.display = "block";
            promo.scrollIntoView({ behavior: "smooth", block: "start" });
        }


        /* =========================
           SLIDER
        ========================= */

        // Jumlah slide asli (tidak termasuk clone)
        const JUMLAH_SLIDE = document.querySelectorAll(".slide:not(.slide-clone)").length;

        let slideSekarang = 1;
        let timerSlider = null;
        let sedangGeser = false;

        function updateSlider(animasi = true) {
            const track = document.querySelector(".slider-track");

            if (!track) return;

            track.style.transition = animasi
                ? "transform 0.8s ease-in-out"
                : "none";

            track.style.transform =
                "translateX(-" + (slideSekarang * 100) + "%)";

            updateDot();
        }

        function updateDot() {
            const dots = document.querySelectorAll(".dot");

            const indexDot = (slideSekarang - 1 + JUMLAH_SLIDE) % JUMLAH_SLIDE;

            dots.forEach(dot => dot.classList.remove("active"));

            if (dots[indexDot]) {
                dots[indexDot].classList.add("active");
            }
        }

        function ubahSlide(arah) {
            if (sedangGeser) return;

            sedangGeser = true;
            slideSekarang += arah;

            updateSlider(true);
            resetTimerSlider();
        }

        function keSlide(index) {
            if (sedangGeser) return;

            sedangGeser = true;
            slideSekarang = index + 1;

            updateSlider(true);
            resetTimerSlider();
        }

        function mulaiTimerSlider() {
            clearInterval(timerSlider);

            timerSlider = setInterval(() => {
                if (!sedangGeser) {
                    ubahSlide(1);
                }
            }, 5000);
        }

        function resetTimerSlider() {
            clearInterval(timerSlider);
            mulaiTimerSlider();
        }

        const sliderTrack = document.querySelector(".slider-track");

        if (sliderTrack) {
            sliderTrack.addEventListener("transitionend", function() {

                if (slideSekarang === JUMLAH_SLIDE + 1) {
                    slideSekarang = 1;
                    updateSlider(false);
                }

                if (slideSekarang === 0) {
                    slideSekarang = JUMLAH_SLIDE;
                    updateSlider(false);
                }

                sedangGeser = false;
            });
        }

/* =========================
           KATEGORI
        ========================= */

        function tampilkanKategori(kategori) {

            const hasil = menu.filter(item => item.kategori === kategori);



            document.getElementById("judulKategori").textContent = kategori;

            document.getElementById("deskripsiKategori").textContent = "Pilihan menu dari kategori " + kategori + ".";

            renderMenu(hasil, "menuKategori");

            const hasilSection = document.getElementById("hasilKategori");
            hasilSection.style.display = "block";

            hasilSection.scrollIntoView({
                behavior: "smooth"
            });

        }


                /* =========================
           ONGKIR
        ========================= */

        const daftarPengiriman = <?= json_encode($daftarPengiriman) ?>;

        function isDineIn() {
            const pilihan = document.querySelector('input[name="jenisPesanan"]:checked');
            return pilihan && pilihan.value === "makan_di_tempat";
        }

        function teksOngkir(ongkir) {
            if (isDineIn()) return "Makan di tempat";
            return ongkir > 0 ? formatRupiah(ongkir) : "Pilih wilayah";
        }

        function ubahJenisPesanan() {
            const dineIn = isDineIn();

            document.getElementById("alamatPelanggan").closest(".form-group").style.display = dineIn ? "none" : "";
            document.getElementById("wilayahPengiriman").closest(".form-group").style.display = dineIn ? "none" : "";

            if (dineIn) {
                document.getElementById("wilayahPengiriman").value = "";
            }

            updateOngkir();
        }

        function getOngkir() {
            if (isDineIn()) return 0;

            const pilihan = document.getElementById("wilayahPengiriman");
            if (!pilihan || pilihan.value === "") return 0;

            const wilayah = daftarPengiriman.find(w => String(w.id) === pilihan.value);
            return wilayah ? Number(wilayah.biaya) : 0;
        }

        function updateOngkir() {
            const ongkir = getOngkir();
            const subtotal = hitungSubtotalPesanan();
            const nasi = jumlahNasi * 5000;

            document.getElementById("summaryOngkir").textContent = teksOngkir(ongkir);

            document.getElementById("totalHarga").textContent =
                formatRupiah(subtotal + nasi + ongkir);
        }


        /* =========================
           NOTIFIKASI
        ========================= */

        function tampilkanToast(pesan, jenis = "info") {
            let toast = document.getElementById("toastNotif");

            if (!toast) {
                toast = document.createElement("div");
                toast.id = "toastNotif";
                document.body.appendChild(toast);
            }

            toast.textContent = pesan;
            toast.className = "toast-notif " + jenis;

            requestAnimationFrame(() => {
                toast.classList.add("tampil");
            });

            clearTimeout(toast._timer);
            toast._timer = setTimeout(() => {
                toast.classList.remove("tampil");
            }, 2800);
        }


/* =========================
           KONFIRMASI PESANAN
        ========================= */

        function tampilkanKonfirmasi(data) {
            if (typeof tutupPembayaran === "function") tutupPembayaran();
            if (typeof tutupPesananDashboard === "function") tutupPesananDashboard();

            document.getElementById("konfirmasiNomor").textContent = "#" + data.pesanan_id;
            document.getElementById("konfirmasiTotal").textContent = formatRupiah(data.total);
            document.getElementById("modalKonfirmasi").style.display = "flex";
        }

        function tutupKonfirmasi() {
            document.getElementById("modalKonfirmasi").style.display = "none";
            location.reload();
        }


        /* =========================
           MODAL LOGIN
        ========================= */

        const sudahLogin = <?= isset($_SESSION['pelanggan_id']) ? 'true' : 'false' ?>;

        function tampilkanModalLogin() {
            document.getElementById("modalLogin").style.display = "flex";
        }

        function tutupModalLogin() {
            document.getElementById("modalLogin").style.display = "none";
        }


        /* =========================
           WISHLIST
        ========================= */

        function simpanWishlist(id, tombol) {

            if (!sudahLogin) {
                tampilkanModalLogin();
                return;
            }

            const data = new FormData();
            data.append("aksi", "tambah");
            data.append("id", id);

            fetch("wishlist_proses.php", {
                method: "POST",
                body: data
            })
            .then(res => {
                if (res.redirected) {
                    tampilkanModalLogin();
                    return;
                }
                tombol.textContent = "Tersimpan ✓";
                tombol.disabled = true;
            })
            .catch(() => {
                tampilkanToast("Gagal menyimpan ke wishlist. Coba lagi.", "peringatan");
            });

        }


        /* =========================
           RENDER MENU
        ========================= */

        function renderMenu(data, elementId) {

            const container = document.getElementById(elementId);

            container.innerHTML = "";

            data.forEach(item => {

                container.innerHTML += `

                    <div class="menu-card">

                        <img
                            src="images/${item.gambar}"
                            alt="${item.nama}"
                            class="menu-image"
                        >

                        <div class="menu-info">

                            <h3>${item.nama}</h3>

                            <p>
                                ${item.deskripsi}
                            </p>

                            <div class="menu-bottom">

                                <span class="menu-price">
                                    ${item.harga_asli > item.harga ? '<s class="harga-coret">' + formatRupiah(item.harga_asli) + '</s> ' : ''}${formatRupiah(item.harga)}
                                </span>

                                <div class="menu-aksi">

                                    <button
                                        class="btn-simpan"
                                        onclick="simpanWishlist(${item.id}, this)"
                                    >
                                        Simpan
                                    </button>

                                    ${item.stok === 0 ? '<span class="stok-habis">Habis</span>' : `<button class="btn-pesan" onclick="bukaModal(${item.id})">Pesan</button>`}

                                </div>

                            </div>

                        </div>

                    </div>

                `;

            });

        }


        /* =========================
           FAVORIT
        ========================= */
function tampilkanFavorit(){

    const favoritId = [
        "2",
        "6",
        "7",
        "8",
        "14",
        "20",
        "26",
        "34"
    ];

    const favorit = menu.filter(item =>
        favoritId.includes(String(item.id))
    );

    renderMenu(favorit, "menuFavorit");
}

        /* =========================
           MODAL
        ========================= */

        function bukaModal(id) {

            menuDipilih = menu.find(item => item.id == id);

            jumlahMenu = 1;

            document.getElementById("modalImage").src =
                "images/" + menuDipilih.gambar;

            document.getElementById("modalNama").textContent =
                menuDipilih.nama;

            document.getElementById("modalHarga").textContent =
                formatRupiah(menuDipilih.harga);

            document.getElementById("modalDeskripsi").textContent =
                menuDipilih.deskripsi;

            document.getElementById("modalJumlah").textContent =
                jumlahMenu;

            updateSubtotal();

            document.getElementById("modalPesan").classList.add("show");

            document.body.classList.add("modal-open");

        }


        function tutupModal() {

            document.getElementById("modalPesan").classList.remove("show");

            document.body.classList.remove("modal-open");

        }


        function ubahJumlah(angka) {

            jumlahMenu += angka;

            if (jumlahMenu < 1) {
                jumlahMenu = 1;
            }

            document.getElementById("modalJumlah").textContent =
                jumlahMenu;

            updateSubtotal();

        }


        function updateSubtotal() {

            if (!menuDipilih) return;

            const subtotal =
                menuDipilih.harga * jumlahMenu;

            document.getElementById("modalSubtotal").textContent =
                formatRupiah(subtotal);

        }


        /* =========================
           DASHBOARD PESANAN
        ========================= */

        function tampilkanPesananSection() {

            const dashboard = document.getElementById("pesanan");

            if (!dashboard || pesanan.length === 0) return;

            renderPesanan();

            dashboard.classList.add("pesanan-visible");
            dashboard.setAttribute("aria-hidden", "false");
            document.body.classList.add("pesanan-dashboard-open");

        }


        function tutupPesananDashboard() {

            const dashboard = document.getElementById("pesanan");

            if (!dashboard) return;

            dashboard.classList.remove("pesanan-visible");
            dashboard.setAttribute("aria-hidden", "true");
            document.body.classList.remove("pesanan-dashboard-open");

        }


        function bukaPesananSection(event) {

            if (event) event.preventDefault();

            // Jika belum ada pesanan, jangan tampilkan dashboard kosong.
            if (pesanan.length === 0) {
                tutupPesananDashboard();
                return;
            }

            tampilkanPesananSection();

        }


        /* =========================
           TAMBAH PESANAN
        ========================= */

        function tambahKePesanan() {

            if (!menuDipilih) return;

            const sudahAda = pesanan.find(
                item => item.id === menuDipilih.id
            );

            if (sudahAda) {

                sudahAda.jumlah += jumlahMenu;

            } else {

                pesanan.push({
                    id: menuDipilih.id,
                    nama: menuDipilih.nama,
                    harga: menuDipilih.harga,
                    gambar: menuDipilih.gambar,
                    jumlah: jumlahMenu
                });

            }

            renderPesanan();

            tutupModal();

        }


        /* =========================
           RENDER PESANAN
        ========================= */

        function updatePesananBadge() {

    const badge = document.getElementById("pesananBadge");

    if (!badge) return;

    const jumlahItem = pesanan.reduce(
        (total, item) => total + item.jumlah,
        0
    );

    badge.textContent = jumlahItem;

    if (jumlahItem > 0) {
        badge.classList.add("show");
    } else {
        badge.classList.remove("show");
    }

} 

      function ubahJumlahPesanan(id, arah) {
          const item = pesanan.find(p => String(p.id) === String(id));
          if (!item) return;

          const jumlahBaru = item.jumlah + arah;
          if (jumlahBaru < 1) return;

          // Batasi sesuai stok menu (kalau stoknya dibatasi)
          const menuItem = menu.find(m => String(m.id) === String(id));
          if (menuItem && menuItem.stok !== null && jumlahBaru > menuItem.stok) {
              tampilkanToast("Stok " + item.nama + " tinggal " + menuItem.stok + " porsi.", "peringatan");
              return;
          }

          item.jumlah = jumlahBaru;
          renderPesanan();
      }

      function renderPesanan() {

    updatePesananBadge();

    const container = document.getElementById("daftarPesanan");
            const summaryContainer = document.getElementById("ringkasanPesanan");

            if (pesanan.length === 0) {

                container.innerHTML = `
                    <div class="pesanan-kosong">
                        <div class="pesanan-kosong-icon">🍽️</div>
                        <h3>Belum Ada Pesanan</h3>
                        <p>Pilih menu terlebih dahulu untuk menambahkannya ke pesanan.</p>
                    </div>
                `;

                summaryContainer.innerHTML = `
                    <div class="summary-empty">Belum ada item.</div>
                `;

                document.getElementById("summarySubtotal").textContent = "Rp0";
                document.getElementById("summaryNasi").textContent = "Rp0";
                document.getElementById("summarySambal").textContent =
                    sambalPilihan === "Tanpa Sambal" ? "Gratis" : sambalPilihan + " · Gratis";
                document.getElementById("totalHarga").textContent = "Rp0";

                return;
            }

            container.innerHTML = "";
            summaryContainer.innerHTML = "";

            let total = 0;

            pesanan.forEach(item => {

                const subtotal = item.harga * item.jumlah;
                total += subtotal;

                container.innerHTML += `
                    <article class="pesanan-item">

                        <div class="pesanan-image-wrap">
                            <img src="images/${item.gambar}" alt="${item.nama}">
                        </div>

                        <div class="pesanan-item-content">

                            <div class="pesanan-item-top">

                                <div class="pesanan-info">
                                    <h4>${item.nama}</h4>
                                    <span class="pesanan-price">${formatRupiah(item.harga)}</span>
                                </div>

                                <button type="button"
                                        class="btn-hapus"
                                        onclick="hapusPesanan(${item.id})"
                                        aria-label="Hapus ${item.nama}"
                                        title="Hapus pesanan">
                                    <span class="hapus-icon">×</span>
                                </button>

                            </div>

                            <div class="pesanan-item-bottom">

                                <div class="quantity-control">
                                    <button type="button" class="quantity-btn" onclick="ubahJumlahPesanan(${item.id}, -1)">−</button>
                                    <span class="quantity-value">${item.jumlah}</span>
                                    <button type="button" class="quantity-btn" onclick="ubahJumlahPesanan(${item.id}, 1)">+</button>
                                </div>

                                <div class="pesanan-subtotal">
                                    <span>Subtotal</span>
                                    <strong>${formatRupiah(subtotal)}</strong>
                                </div>

                            </div>

                        </div>

                    </article>
                `;

                summaryContainer.innerHTML += `
                    <div class="summary-item">
                        <div>
                            <strong>${item.nama}</strong>
                            <span>${item.jumlah} × ${formatRupiah(item.harga)}</span>
                        </div>
                        <strong>${formatRupiah(subtotal)}</strong>
                    </div>
                `;
            });

            const nasiTotal = jumlahNasi * 5000;
            const grandTotal = total + nasiTotal;

            document.getElementById("summarySubtotal").textContent =
                formatRupiah(total);

            document.getElementById("summaryNasi").textContent =
                formatRupiah(nasiTotal);

            document.getElementById("summarySambal").textContent =
                sambalPilihan === "Tanpa Sambal"
                    ? "Gratis"
                    : sambalPilihan + " · Gratis";

            document.getElementById("summaryOngkir").textContent = teksOngkir(getOngkir());

            document.getElementById("totalHarga").textContent =
                formatRupiah(grandTotal + getOngkir());
        }



        /* =========================
           TAMBAHAN NASI & SAMBAL
        ========================= */

        function hitungSubtotalPesanan() {

            return pesanan.reduce(
                (total, item) =>
                    total + (item.harga * item.jumlah),
                0
            );

        }


        function ubahNasi(perubahan) {

            jumlahNasi = Math.max(
                0,
                jumlahNasi + perubahan
            );

            const jumlahNasiEl =
                document.getElementById("jumlahNasi");

            if (jumlahNasiEl) {
                jumlahNasiEl.textContent = jumlahNasi;
            }

            renderPesanan();

        }


        function pilihSambal(pilihan) {

            sambalPilihan = pilihan;

            renderPesanan();

        }


        /* =========================
           PEMBAYARAN
        ========================= */

        function bukaPembayaran() {

            if (pesanan.length === 0) {
                tampilkanToast("Silakan pilih menu terlebih dahulu.", "peringatan");
                return;
            }

            const subtotal = hitungSubtotalPesanan();
            const nasiTotal = jumlahNasi * 5000;
            const total = subtotal + nasiTotal + getOngkir();

            const paymentTotal =
                document.getElementById("paymentTotal");

            if (paymentTotal) {
                paymentTotal.textContent =
                    formatRupiah(total);
            }

            const modal =
                document.getElementById("paymentModal");

            if (modal) {
                modal.classList.add("show");
                modal.setAttribute("aria-hidden", "false");
                document.body.classList.add("payment-open");
            }

        }


        function tutupPembayaran() {

            const modal =
                document.getElementById("paymentModal");

            if (modal) {
                modal.classList.remove("show");
                modal.setAttribute("aria-hidden", "true");
            }

            document.body.classList.remove("payment-open");

        }


        function pilihPembayaran(metode) {

            metodePembayaran = metode;

            document
                .querySelectorAll(".payment-method")
                .forEach(button => {

                    button.classList.toggle(
                        "active",
                        button.dataset.payment === metode
                    );

                });

        }


        function konfirmasiPesanan() {

    if (pesanan.length === 0) {
        tampilkanToast("Belum ada pesanan.", "peringatan");
        return;
    }


    const nama = document.getElementById("namaPelanggan").value;
    const hp = document.getElementById("nomorHp").value;
    const alamat = document.getElementById("alamatPelanggan").value;


    if(nama === "" || hp === "" || (!isDineIn() && (alamat === "" || document.getElementById("wilayahPengiriman").value === ""))){
        tampilkanToast("Lengkapi data pemesan dulu.", "peringatan");
        return;
    }


    const subtotal = hitungSubtotalPesanan();
    const nasiTotal = jumlahNasi * 5000;
    const total = subtotal + nasiTotal + getOngkir();

    console.log("DATA KIRIM", pesanan);


    fetch("simpan_pesanan.php", {

        method:"POST",

        headers:{
            "Content-Type":"application/json"
        },

        body:JSON.stringify({

            nama:nama,
            hp:hp,
            alamat:isDineIn() ? "Makan di tempat" : alamat,
            jenis:isDineIn() ? "makan_di_tempat" : "antar",
            metode:metodePembayaran,
            wilayah:document.getElementById("wilayahPengiriman").value,
            nasi:jumlahNasi,
            total:total,
            pesanan:pesanan

        })

    })


    .then(res=>res.json())

   .then(data=>{

console.log(data);

if(data.status=="success"){

    tampilkanKonfirmasi(data);

    tutupPembayaran();



}

else{

tampilkanToast("❌ Pesanan gagal dikirim", "peringatan");

}

})


}


        /* =========================
           HAPUS PESANAN
        ========================= */

        function hapusPesanan(id) {

            pesanan = pesanan.filter(
                item => item.id !== id
            );

            renderPesanan();

        }


        /* =========================
           SCROLL KATEGORI
        ========================= */

        function scrollToKategori(event) {

            if (event) event.preventDefault();

            tutupPesananDashboard();

            const kategori = document.getElementById("kategori");

            if (kategori) {
                kategori.scrollIntoView({
                    behavior: "smooth",
                    block: "start"
                });
            }

        }


        /* =========================
           TUTUP MODAL KLIK LUAR
        ========================= */

        document.getElementById("modalPesan").addEventListener(
            "click",
            function(event) {

                if (event.target === this) {
                    tutupModal();
                }

            }
        );


        /* =========================
           ESC UNTUK TUTUP MODAL
        ========================= */

        document.addEventListener("keydown", function(event) {

            if (event.key === "Escape") {
                tutupModal();
            }

        });


        /* =========================
           START
        ========================= */

                tampilkanFavorit();

        // Jika datang dari paket.php (index.php?pesan=ID), langsung buka pop-up pesan
        const paramPesan = new URLSearchParams(window.location.search).get("pesan");

        if (paramPesan) {
            bukaModal(paramPesan);
        }

        if (window.location.hash === "#pesanan") {
            tampilkanPesananSection();
        }

        updateSlider(false);
        mulaiTimerSlider();

    </script>

    <div class="modal-login modal-sukses" id="modalKonfirmasi" style="display: none;">
        <div class="sukses-kotak">
            <div class="sukses-ikon">✅</div>
            <h2 class="sukses-judul">Pesanan Berhasil!</h2>
            <p class="sukses-teks">Simpan nomor pesanan ini untuk melacak status pesananmu.</p>

            <div class="sukses-nomor" id="konfirmasiNomor">#0</div>

            <p class="sukses-total">Total: <strong id="konfirmasiTotal">Rp0</strong></p>

            <div class="sukses-aksi">
                <a href="lacak.php" class="sukses-tombol-kedua">Lacak Pesanan</a>
                <button type="button" class="sukses-tombol-utama" onclick="tutupKonfirmasi()">Tutup</button>
            </div>
        </div>
    </div>

    <div class="modal-login" id="modalLogin" style="display: none;" onclick="if (event.target === this) tutupModalLogin()">
        <div class="modal-login-kotak">
            <div class="modal-login-ikon">🔒</div>
            <h3>Masuk dulu yuk</h3>
            <p>Simpan menu favoritmu dan lihat daftarnya kapan saja dengan masuk ke akun RM Rajo Salero.</p>

            <div class="modal-login-aksi">
                <a href="login_pelanggan.php" class="modal-btn-utama">Masuk</a>
                <a href="daftar.php" class="modal-btn-kedua">Daftar Akun</a>
            </div>

            <button type="button" class="modal-login-nanti" onclick="tutupModalLogin()">Nanti saja</button>
        </div>
    </div>

</body>

</html>