<?php
require __DIR__ . '/db.php';

// Self-healing: ensure the requests table exists on first use.
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS richieste (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    prodotto VARCHAR(120) NOT NULL,
    note VARCHAR(600) NULL,
    contatti VARCHAR(120) NULL,
    ip VARCHAR(45) NULL,
    creato_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$success = isset($_GET['ok']);
$error = null;
$old = ['prodotto' => '', 'note' => '', 'contatti' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['prodotto']  = trim($_POST['prodotto'] ?? '');
    $old['note']      = trim($_POST['note'] ?? '');
    $old['contatti']  = trim($_POST['contatti'] ?? '');
    $honeypot = $_POST['website'] ?? '';
    $ts = (int)($_POST['ts'] ?? 0);

    if ($honeypot !== '') {
        // Bot caught by the honeypot field: pretend success, save nothing.
        header('Location: chiedicelo.php?ok=1');
        exit;
    }
    if ($ts > 0 && time() - $ts < 3) {
        $error = 'Compilatione troppo veloce: riprova.';
    } elseif ($old['prodotto'] === '') {
        $error = 'Scrivi il prodotto che cerchi.';
    } elseif (mb_strlen($old['prodotto']) > 120 || mb_strlen($old['note']) > 600 || mb_strlen($old['contatti']) > 120) {
        $error = 'Il testo è troppo lungo.';
    } else {
        $stmt = $conn->prepare("INSERT INTO richieste (prodotto, note, contatti, ip) VALUES (?, ?, ?, ?)");
        if ($stmt) {
            $note     = $old['note'] !== '' ? $old['note'] : null;
            $contatti = $old['contatti'] !== '' ? $old['contatti'] : null;
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            $stmt->bind_param('ssss', $old['prodotto'], $note, $contatti, $ip);
            if ($stmt->execute()) {
                header('Location: chiedicelo.php?ok=1');
                exit;
            }
            $error = 'Invio non riuscito: riprova.';
        } else {
            $error = 'Errore interno: riprova.';
        }
    }
}

$pageTitle = 'Chiedicelo';
require __DIR__ . '/header.php';
?>
<main class="container">
    <div class="info-hero request-hero">
        <h1><i class="fa-solid fa-lightbulb"></i> Non lo trovi? Chiedicelo</h1>
        <p>Cerchi un prodotto che non troviamo a catalogo? Scrivercelo: ci aiuta a capire cosa serve davvero sul territorio e, se possibile, lo aggiungiamo al catalogo o lo ordiniamo per te.</p>

        <?php if ($success): ?>
            <div class="form-flash form-flash-success">Grazie! La tua richiesta è stata registrata: la valuteremo al più presto.</div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="form-flash form-flash-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form class="request-form" method="post" action="chiedicelo.php">
            <input type="hidden" name="ts" value="<?= time(); ?>">
            <div class="hp-field" aria-hidden="true">
                <label for="website">Non compilare questo campo</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="form-group">
                <label for="prodotto">Che prodotto cerchi? *</label>
                <input type="text" id="prodotto" name="prodotto" maxlength="120" required
                       placeholder="es. tubo del gas 3/4, vernice anticorrosione…"
                       value="<?= htmlspecialchars($old['prodotto']) ?>">
            </div>

            <div class="form-group">
                <label for="note">Dettagli (facoltativo)</label>
                <textarea id="note" name="note" rows="4" maxlength="600"
                          placeholder="Misure, colore, uso previsto…"><?= htmlspecialchars($old['note']) ?></textarea>
            </div>

            <div class="form-group">
                <label for="contatti">Il tuo contatto (facoltativo)</label>
                <input type="text" id="contatti" name="contatti" maxlength="120"
                       placeholder="Email o telefono, se vuoi una risposta"
                       value="<?= htmlspecialchars($old['contatti']) ?>">
            </div>

            <button type="submit" class="btn"><i class="fa-solid fa-paper-plane"></i> Invia la richiesta</button>
            <p class="form-hint">I campi con * sono obbligatori. I dati servono solo per rispondere alla tua richiesta.</p>
        </form>
    </div>
</main>
<?php require __DIR__ . '/footer.php'; ?>