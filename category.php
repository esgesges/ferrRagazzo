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
// Seasonal items first (explicit split => stable regardless of PHP version)
$seasonal = []; $regular = [];
foreach ($products as $p) {
    if (!empty($p['stagionale'])) { $seasonal[] = $p; } else { $regular[] = $p; }
}
$products = array_merge($seasonal, $regular);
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
                <?php
                    $hasPrice = isset($p['prezzo']) && $p['prezzo'] !== null && $p['prezzo'] !== '';
                    $sconto = (int)($p['sconto'] ?? 0);
                    $hasDiscount = $hasPrice && $sconto > 0;
                    $prezzoOriginale = $hasPrice ? (float)$p['prezzo'] : 0.0;
                    $prezzoScontato = $hasDiscount ? $prezzoOriginale * (1 - $sconto / 100) : $prezzoOriginale;
                ?>
                <article class="product-card<?= !empty($p['stagionale']) ? ' is-seasonal' : '' ?>">
                    <div class="product-image">
                        <img src="<?= htmlspecialchars($p['path'] ?? '') ?>" alt="<?= htmlspecialchars($p['titolo'] ?? $cat['title']) ?>" loading="lazy">
                        <?php if ($hasDiscount): ?>
                            <span class="discount-badge">-<?= $sconto ?>%</span>
                        <?php endif; ?>
                        <?php if (!empty($p['stagionale'])): ?>
                            <span class="season-chip"><?= htmlspecialchars($p['stagione'] ?: 'Stagionale') ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="product-body">
                        <h2><?= htmlspecialchars($p['titolo'] ?? '') ?></h2>
                        <?php if (!empty($p['descrizione'])): ?>
                            <p class="product-desc"><?= htmlspecialchars($p['descrizione']) ?></p>
                        <?php endif; ?>
                        <?php if ($hasPrice): ?>
                            <p class="product-price">
                                <?php if ($hasDiscount): ?>
                                    <span class="price-old"><?= formatEuro($prezzoOriginale) ?></span>
                                    <span class="price-new"><?= formatEuro($prezzoScontato) ?></span>
                                <?php else: ?>
                                    <span class="price-new"><?= formatEuro($prezzoOriginale) ?></span>
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/footer.php'; ?>
