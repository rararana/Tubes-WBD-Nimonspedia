    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Nimonspedia</h3>
                    <p>Platform jual beli online terpercaya</p>
                </div>
                <div class="footer-section">
                    <h4>Tautan</h4>
                    <ul>
                        <li><a href="/frontend/index.php">Beranda</a></li>
                        <li><a href="/frontend/products.php">Produk</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Kontak</h4>
                    <p>Email: info@nimonspedia.com</p>
                    <p>Telepon: (021) 1234-5678</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> Nimonspedia. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="/frontend/js/main.js"></script>
    <?php if (isset($additionalJS)): ?>
        <?php foreach ($additionalJS as $js): ?>
            <script src="<?= htmlspecialchars($js) ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
