<?php
// Shared category-page renderer. Usage: require this file with $catSlug set.
$catSlug = $catSlug ?? null;
$cat = $categories[$catSlug] ?? null;
if (!$cat) { http_response_code(404); die('Categoria non trovata'); }

$pageTitle = $cat['title'];
$currentCat = $catSlug;
require __DIR__ . '/header.php';
$cat = $categories[$catSlug];   // restore after header.php

$products = [];
$safeTable = mysqli_real_escape_string($conn, $cat['table']);
$result = mysqli_query($conn, "SELECT * FROM `$safeTable`");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }
    mysqli_free_result($result);
}
?>
<main class="container">
    <div class="page-hero">
        <img src="<?= htmlspecialchars($cat['image']) ?>" alt="" class="page-hero-img">
        <div class="page-hero-text">
            <h1 class="secTitle"><?= strtoupper(htmlspecialchars($cat['title'])) ?></h1>
            <?php if (count($products) === 0): ?>
                <p class="page-subtitle">0 prodotti</p>
            <?php endif; ?>
        </div>
    </div>

    <?php if (empty($products)): ?>
        <p class="empty-state">Nessun prodotto disponibile in questa categoria al momento.</p>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $p): ?>
                <article class="product-card">
                    <div class="product-image">
                        <img src="<?= htmlspecialchars($p['path'] ?? '') ?>" alt="<?= htmlspecialchars($p['titolo'] ?? $cat['title']) ?>" loading="lazy">
                    </div>
                    <div class="product-body">
                        <h2><?= htmlspecialchars($p['titolo'] ?? '') ?></h2>
                        <?php if (!empty($p['descrizione'])): ?>
                            <p class="product-desc"><?= htmlspecialchars($p['descrizione']) ?></p>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/footer.php'; ?>
