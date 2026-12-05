<?php
require __DIR__ . '/db.php';

$rows = []; $titles = []; $descs = [];
$result = mysqli_query($conn, "SELECT * FROM prodotti");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row['path']; $titles[] = $row['titolo']; $descs[] = $row['descrizione'];
    }
    mysqli_free_result($result);
}
$pageTitle = 'Home';
require __DIR__ . '/header.php';
?>
<main>
    <section id="offerte" aria-label="Offerte in evidenza">
        <div id="text-content">
            <h1 id="offTitle"><?= htmlspecialchars($titles[0] ?? 'Ferramenta Ragazzo') ?></h1>
            <p id="offDescription"><?= htmlspecialchars($descs[0] ?? 'I nostri prodotti, la nostra passione') ?></p>
        </div>
        <div id="offImg"><img id="rotator" src="<?= htmlspecialchars($rows[0] ?? 'img/ferrRagazzo.svg') ?>" alt="Ferramenta Ragazzo"></div>
    </section>

    <div class="container">
        <h1 id="cco">CHE COSA OFFRIAMO</h1>
        <div class="category-grid">
            <?php foreach ($categories as $slug => $cat): ?>
                <a class="section-card" href="<?= $slug ?>.php">
                    <div class="section-image">
                        <img src="<?= htmlspecialchars($cat['image']) ?>" alt="<?= htmlspecialchars($cat['title']) ?>" loading="lazy">
                    </div>
                    <div class="section-text"><?= htmlspecialchars($cat['title']) ?></div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</main>
<script>
    (function() {
        const imgs = <?= json_encode($rows, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const titles = <?= json_encode($titles, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const descs = <?= json_encode($descs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const rotator = document.getElementById('rotator');
        const titleEl = document.getElementById('offTitle');
        const descEl = document.getElementById('offDescription');
        if (!imgs.length || !rotator) return;
        let i = 0;
        function updateDisplay() {
            rotator.src = imgs[i];
            titleEl.textContent = titles[i] ?? '';
            descEl.textContent = descs[i] ?? '';
        }
        updateDisplay();
        setInterval(() => { i = (i + 1) % imgs.length; updateDisplay(); }, 6000);
    })();
</script>
<?php require __DIR__ . '/footer.php'; ?>
