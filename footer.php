<footer>
    <div class="footer-inner">
        <div class="footer-brand">
            <img src="img/logo.png" alt="Ferramenta Ragazzo" class="footer-logo">
            <p class="footer-tagline">Ferramenta, giardinaggio, pitture e materiale elettrico dal 1970.</p>
        </div>
        <div class="footer-col">
            <h3>Contatti</h3>
            <p><i class="fa-solid fa-location-dot"></i> Via Prele 11, 37060 Sona</p>
            <p><i class="fa-solid fa-phone"></i> <a href="tel:+390456080042">045 6080042</a></p>
            <p><i class="fa-solid fa-envelope"></i> <a href="mailto:info@ferramentaragazzo.it">info@ferramentaragazzo.it</a></p>
            <p><i class="fa-solid fa-lightbulb"></i> <a href="chiedicelo.php">Non lo trovi? Chiedicelo</a></p>
        </div>
        <div class="footer-col">
            <h3>Orari</h3>
            <p><i class="fa-solid fa-clock"></i> Lun–Ven: 8:30–12:30, 15:00–19:00</p>
            <p>Sab: 8:30–12:30</p>
        </div>
        <div class="footer-col">
            <h3>Prodotti</h3>
            <ul class="footer-links">
                <?php foreach ($categories as $slug => $cat): ?>
                    <li><a href="<?= $slug ?>.php"><?= htmlspecialchars($cat['title']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        &copy; <?= date('Y') ?> Ferramenta Ragazzo — Tutti i diritti riservati
    </div>
</footer>
<a href="#" class="floating-btn scroll-top-btn" id="scrollTopBtn" aria-label="Torna su">
    <i class="fa-solid fa-arrow-up"></i>
    <span class="tooltip">Torna su</span>
</a>
<script src="dropdown.js"></script>
<script>
    (function() {
        const btn = document.getElementById('scrollTopBtn');
        if (!btn) return;
        window.addEventListener('scroll', function() {
            btn.classList.toggle('visible', window.pageYOffset > 300);
        }, { passive: true });
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    })();
</script>
</body>
</html>
