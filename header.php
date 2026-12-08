<?php
// Shared header. Expects $pageTitle to be set.
$pageTitle = $pageTitle ?? 'Ferramenta Ragazzo';
$currentCat = $currentCat ?? null;
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Ferramenta Ragazzo - ferramenta, giardinaggio, pitture, pulizia e materiale elettrico">
    <title><?= htmlspecialchars($pageTitle) ?> - Ferramenta Ragazzo</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="icon" href="img/logo.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header>
        <a href="index.php" class="logo-link">
            <img id="logo" src="img/logo.png" alt="Ferramenta Ragazzo logo">
        </a>

        <div class="dropdown" id="menuP">
            <button type="button" class="dropdown-toggle" aria-haspopup="true" aria-expanded="false">
                <span class="dropdown-label"><?= $currentCat && isset($categories[$currentCat]) ? htmlspecialchars($categories[$currentCat]['title']) : 'Prodotti' ?></span>
                <i class="fa-solid fa-chevron-down"></i>
            </button>
            <div class="dropdown-menu" role="menu">
                <?php foreach ($categories as $slug => $navCat): ?>
                    <div class="dropdown-item <?= $currentCat === $slug ? 'active' : '' ?>" role="menuitem" data-value="<?= $slug ?>" data-href="<?= $slug ?>.php">
                        <i class="<?= catIcon($slug) ?>"></i> <?= htmlspecialchars($navCat['title']) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="header-buttons">
            <a href="chiedicelo.php" class="btn"><i class="fa-solid fa-lightbulb"></i> CHIEDI</a>
            <a href="info.php" class="btn"><i class="fa-solid fa-circle-info"></i> INFO</a>
        </div>
    </header>
<?php
function catIcon($slug) {
    $icons = [
        'utensileria'  => 'fa-solid fa-screwdriver-wrench',
        'giardinaggio' => 'fa-solid fa-seedling',
        'ferramenta'   => 'fa-solid fa-hammer',
        'pitture'      => 'fa-solid fa-paint-roller',
        'pulizia'      => 'fa-solid fa-broom',
        'matElettrico' => 'fa-solid fa-bolt',
    ];
    return $icons[$slug] ?? 'fa-solid fa-tag';
}
