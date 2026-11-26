</main>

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

        <?php if (!empty($set['alamat']) || !empty($set['telepon'])): ?>
            <p class="footer-kontak">
                <?= htmlspecialchars($set['alamat']) ?>
                <?php if (!empty($set['telepon'])): ?>
                    &nbsp;·&nbsp; <?= htmlspecialchars($set['telepon']) ?>
                <?php endif; ?>
            </p>
        <?php endif; ?>

        <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($set['nama_toko']) ?>. Hak cipta dilindungi.</p>
    </footer>

</body>
</html>