<?php
require __DIR__ . '/db.php';   // provides $conn (mysqli), $categories and formatEuro()

// Collect SQL errors to show inside the page body
$sqlErrors = [];
// Success / error messages shown at the top of the page
$flash = [];

// Runtime debug info to help trace flow
$debugInfo = [
    'requestMethod' => $_SERVER['REQUEST_METHOD'] ?? '',
    'postKeys' => array_keys($_POST ?? []),
    'getKeys' => array_keys($_GET ?? []),
    'selectedTable' => null,
    'mode' => 'add',
    'fileError' => $_FILES['product_image']['error'] ?? null,
    'targetDirWritable' => is_writable('img/'),
];

// Helper: get candidate tables that have expected columns
function getCandidateTables($conn) {
    $tables = [];
    $sql = "SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME IN ('titolo','descrizione','path') GROUP BY TABLE_NAME HAVING COUNT(DISTINCT COLUMN_NAME) = 3";
    if ($res = mysqli_query($conn, $sql)) {
        while ($row = mysqli_fetch_assoc($res)) {
            $tables[] = $row['TABLE_NAME'];
        }
        mysqli_free_result($res);
    }
    return $tables;
}

// Helper: get primary key column for a table
function getPrimaryKeyColumn($conn, $tableName) {
    $tableNameEscaped = mysqli_real_escape_string($conn, $tableName);
    $sql = "SELECT COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . $tableNameEscaped . "' AND CONSTRAINT_NAME = 'PRIMARY' LIMIT 1";
    if ($res = mysqli_query($conn, $sql)) {
        $row = mysqli_fetch_assoc($res);
        mysqli_free_result($res);
        if ($row && isset($row['COLUMN_NAME'])) {
            return $row['COLUMN_NAME'];
        }
    }
    return null;
}

// Helper: queue SQL error with context to render in body
function addSqlError($context, $sql, $errorText) {
    global $sqlErrors;
    $sqlErrors[] = [
        'context' => (string)$context,
        'sql' => (string)$sql,
        'error' => (string)$errorText,
    ];
}

// Helper: validate, resize and save an uploaded product image.
// Returns ['success' => bool, 'path' => string|null, 'error' => string|null]
function processProductImage($file, $targetDir) {
    if (!isset($file) || !isset($file['error'])) {
        return ['success' => false, 'path' => null, 'error' => 'Nessun file caricato.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $msgs = [
            UPLOAD_ERR_INI_SIZE   => 'Il file supera il limite consentito dal server.',
            UPLOAD_ERR_FORM_SIZE  => 'Il file supera la dimensione massima del form.',
            UPLOAD_ERR_PARTIAL    => 'Caricamento parziale del file, riprova.',
            UPLOAD_ERR_NO_FILE    => 'Nessun file caricato.',
            UPLOAD_ERR_NO_TMP_DIR => 'Cartella temporanea mancante sul server.',
            UPLOAD_ERR_CANT_WRITE => 'Scrittura su disco fallita.',
            UPLOAD_ERR_EXTENSION  => 'Caricamento bloccato da un\'estensione PHP.',
        ];
        return ['success' => false, 'path' => null, 'error' => $msgs[$file['error']] ?? 'Errore durante il caricamento.'];
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['success' => false, 'path' => null, 'error' => 'Immagine troppo grande (massimo 5MB).'];
    }
    $check = @getimagesize($file['tmp_name']);
    if ($check === false) {
        return ['success' => false, 'path' => null, 'error' => 'Il file caricato non è un\'immagine valida.'];
    }
    $allowed = [
        IMAGETYPE_JPEG => ['ext' => 'jpg', 'load' => 'imagecreatefromjpeg'],
        IMAGETYPE_PNG  => ['ext' => 'png', 'load' => 'imagecreatefrompng'],
        IMAGETYPE_GIF  => ['ext' => 'gif', 'load' => 'imagecreatefromgif'],
    ];
    if (!isset($allowed[$check[2]])) {
        return ['success' => false, 'path' => null, 'error' => 'Formato non supportato. Usa JPG, PNG o GIF.'];
    }
    $cfg = $allowed[$check[2]];
    $loader = $cfg['load'];
    $src = @$loader($file['tmp_name']);
    if (!$src) {
        return ['success' => false, 'path' => null, 'error' => 'Impossibile leggere l\'immagine.'];
    }
    // Resize so the largest side is at most 1200px (keeps quality, cuts file size)
    $w = imagesx($src); $h = imagesy($src);
    $maxSide = 1200;
    if (($w > $maxSide || $h > $maxSide) && function_exists('imagescale')) {
        $ratio = min($maxSide / $w, $maxSide / $h);
        $nw = max(1, (int)round($w * $ratio));
        $nh = max(1, (int)round($h * $ratio));
        $scaled = @imagescale($src, $nw, $nh);
        if ($scaled) { imagedestroy($src); $src = $scaled; }
    }
    if (!is_dir($targetDir)) { @mkdir($targetDir, 0755, true); }
    $newFileName = uniqid('img_') . '.' . $cfg['ext'];
    $target = $targetDir . $newFileName;
    $ok = false;
    if ($cfg['ext'] === 'jpg') {
        $ok = @imagejpeg($src, $target, 85);
    } elseif ($cfg['ext'] === 'png') {
        $ok = @imagepng($src, $target);
    } elseif ($cfg['ext'] === 'gif') {
        $ok = @imagegif($src, $target);
    }
    imagedestroy($src);
    if (!$ok) {
        // Fallback: keep the original uploaded file as-is
        if (@move_uploaded_file($file['tmp_name'], $target)) {
            return ['success' => true, 'path' => $target, 'error' => null];
        }
        return ['success' => false, 'path' => null, 'error' => 'Salvataggio immagine fallito.'];
    }
    return ['success' => true, 'path' => $target, 'error' => null];
}

// Determine selected table
$candidateTables = getCandidateTables($conn);
$defaultTable = in_array('prodotti', $candidateTables, true) ? 'prodotti' : (count($candidateTables) > 0 ? $candidateTables[0] : null);
$selectedTable = $defaultTable;
if (isset($_GET['table']) && in_array($_GET['table'], $candidateTables, true)) {
    $selectedTable = $_GET['table'];
}
if (isset($_POST['selected_table']) && in_array($_POST['selected_table'], $candidateTables, true)) {
    $selectedTable = $_POST['selected_table'];
}
$debugInfo['selectedTable'] = $selectedTable;
$primaryKey = $selectedTable ? getPrimaryKeyColumn($conn, $selectedTable) : null;

// ---- Handle product deletion (POST) ----
if (isset($_POST['delete_product']) && isset($_POST['product_id']) && $selectedTable && $primaryKey) {
    $pid = mysqli_real_escape_string($conn, $_POST['product_id']);
    $delete_sql = "DELETE FROM `" . $selectedTable . "` WHERE `" . $primaryKey . "` = '" . $pid . "'";
    if (mysqli_query($conn, $delete_sql)) {
        $flash[] = ['type' => 'success', 'msg' => 'Prodotto eliminato con successo.'];
    } else {
        addSqlError('delete', $delete_sql, mysqli_error($conn));
    }
}

// ---- Handle "Chiedicelo" request deletion (POST) ----
if (isset($_POST['delete_richiesta']) && isset($_POST['richiesta_id'])) {
    $rid = mysqli_real_escape_string($conn, $_POST['richiesta_id']);
    $delete_sql = "DELETE FROM richieste WHERE id = '$rid'";
    if (mysqli_query($conn, $delete_sql)) {
        $flash[] = ['type' => 'success', 'msg' => 'Richiesta eliminata.'];
    } else {
        addSqlError('delete_richiesta', $delete_sql, mysqli_error($conn));
    }
}

// ---- Handle product add / update (POST) ----
$isUpdate = isset($_POST['update_product']) && $_POST['update_product'] == '1';
if (isset($_POST['add_product']) && $selectedTable && $primaryKey) {
    $debugInfo['mode'] = $isUpdate ? 'update' : 'add';

    $titolo = trim($_POST['titolo'] ?? '');
    $descrizione = trim($_POST['descrizione'] ?? '');

    if ($titolo === '') {
        $flash[] = ['type' => 'error', 'msg' => 'Il titolo del prodotto è obbligatorio.'];
    } else {
        // Price (optional). Empty => NULL.
        $prezzo = null;
        if (isset($_POST['prezzo']) && $_POST['prezzo'] !== '' && is_numeric($_POST['prezzo'])) {
            $prezzo = sprintf('%.2f', max(0, (float)$_POST['prezzo']));
        }
        // Discount percentage 0-100 (optional).
        $sconto = 0;
        if (isset($_POST['sconto']) && $_POST['sconto'] !== '' && is_numeric($_POST['sconto'])) {
            $sconto = max(0, min(100, (int)$_POST['sconto']));
        }
        // Seasonal flag + season name.
        $stagionale = isset($_POST['stagionale']) ? 1 : 0;
        $stagione = trim($_POST['stagione'] ?? '');
        $stagione = ($stagione !== '') ? $stagione : null;

        // Image: on update we can keep the existing one; on add it is required.
        $imagePath = trim($_POST['existing_path'] ?? '');
        $hasUpload = isset($_FILES['product_image'])
            && $_FILES['product_image']['error'] === UPLOAD_ERR_OK
            && ($_FILES['product_image']['size'] ?? 0) > 0;
        $imageOk = true;

        if ($hasUpload) {
            $res = processProductImage($_FILES['product_image'], 'img/');
            if ($res['success']) {
                $imagePath = $res['path'];
            } else {
                $imageOk = false;
                $flash[] = ['type' => 'error', 'msg' => $res['error']];
            }
        } elseif (!$isUpdate) {
            $imageOk = false;
            $flash[] = ['type' => 'error', 'msg' => 'Devi caricare un\'immagine per il prodotto.'];
        }
        // On update without a new upload, $imagePath keeps the existing path.

        if ($imageOk) {
            $titoloEsc = mysqli_real_escape_string($conn, $titolo);
            $descEsc = mysqli_real_escape_string($conn, $descrizione);
            $pathEsc = mysqli_real_escape_string($conn, $imagePath);
            $prezzoSql = ($prezzo !== null) ? "'" . $prezzo . "'" : "NULL";
            $stagioneSql = ($stagione !== null) ? "'" . mysqli_real_escape_string($conn, $stagione) . "'" : "NULL";

            if ($isUpdate && trim($_POST['product_id'] ?? '') !== '') {
                $pid = mysqli_real_escape_string($conn, $_POST['product_id']);
                $sql = "UPDATE `" . $selectedTable . "` SET titolo='$titoloEsc', descrizione='$descEsc', path='$pathEsc', prezzo=$prezzoSql, sconto=$sconto, stagionale=$stagionale, stagione=$stagioneSql WHERE `" . $primaryKey . "` = '$pid'";
                $debugInfo['attemptedSql'] = $sql;
                if (mysqli_query($conn, $sql)) {
                    $flash[] = ['type' => 'success', 'msg' => 'Prodotto aggiornato con successo!'];
                } else {
                    addSqlError('update', $sql, mysqli_error($conn));
                }
            } else {
                $sql = "INSERT INTO `" . $selectedTable . "` (titolo, descrizione, path, prezzo, sconto, stagionale, stagione) VALUES ('$titoloEsc', '$descEsc', '$pathEsc', $prezzoSql, $sconto, $stagionale, $stagioneSql)";
                $debugInfo['attemptedSql'] = $sql;
                if (mysqli_query($conn, $sql)) {
                    $flash[] = ['type' => 'success', 'msg' => 'Prodotto aggiunto con successo!'];
                } else {
                    addSqlError('insert', $sql, mysqli_error($conn));
                    // Remove the uploaded file if the insert failed
                    if ($hasUpload && $imagePath !== '' && file_exists($imagePath)) {
                        @unlink($imagePath);
                    }
                }
            }
        }
    }
}

// ---- Load the product to edit (GET ?edit=<id>) ----
$editProduct = null;
if (!$isUpdate && isset($_GET['edit']) && trim($_GET['edit']) !== '' && $selectedTable && $primaryKey) {
    $eid = trim($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM `" . $selectedTable . "` WHERE `" . $primaryKey . "` = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("s", $eid);
        $stmt->execute();
        $res = $stmt->get_result();
        $editProduct = $res ? $res->fetch_assoc() : null;
        if ($res) { $res->free(); }
        $stmt->close();
    }
    if (!$editProduct) {
        $flash[] = ['type' => 'error', 'msg' => 'Prodotto da modificare non trovato.'];
    }
}
$editMode = ($editProduct !== null);
?>

<!DOCTYPE html>
<html lang="it">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Panel - Ferramenta Ragazzo</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; background:#f4f5f7; color:#1f2937; }
            h1 { color: #333; }
            table { border-collapse: collapse; width: 100%; margin-bottom: 20px; background:#fff; }
            th, td { padding: 8px; text-align: left; border-bottom: 1px solid #eee; vertical-align: middle; }
            th { background-color: #f2f2f2; }
            .thumb { width: 52px; height: 52px; object-fit: cover; border-radius: 8px; display:block; }
            .form-container { margin-top: 20px; border: 1px solid #ddd; padding: 15px; background-color: #fff; border-radius: 10px; }
            .form-group { margin-bottom: 15px; }
            .form-row { display: flex; gap: 15px; flex-wrap: wrap; }
            .form-row .form-group { flex: 1; min-width: 160px; }
            label { display: block; margin-bottom: 5px; font-weight: bold; }
            input[type="text"], input[type="number"] { width: 100%; padding: 8px; box-sizing: border-box; }
            .checkbox-group { display: flex; align-items: center; gap: 8px; }
            .checkbox-group input[type="checkbox"] { width: auto; }
            button, input[type="submit"] { background-color: #4CAF50; color: white; padding: 10px 15px; border: none; cursor: pointer; margin-right: 10px; border-radius: 6px; }
            button:hover, input[type="submit"]:hover { background-color: #45a049; }
            .delete-btn { background-color: #f44336; }
            .delete-btn:hover { background-color: #d32f2f; }
            .btn-secondary { background-color: #6b7280; color: #fff; padding: 10px 15px; border-radius: 6px; text-decoration: none; display: inline-block; }
            .btn-secondary:hover { background-color: #4b5563; }
            .btn-edit { background-color: #2563eb; color: #fff; padding: 6px 12px; border-radius: 6px; text-decoration: none; display: inline-block; font-size: 14px; }
            .btn-edit:hover { background-color: #1d4ed8; }
            .mini-badge { background:#dc2626; color:#fff; border-radius:10px; padding:1px 7px; font-size:12px; margin-left:4px; }
            .mini-chip { background:#ff6200; color:#fff; border-radius:10px; padding:1px 8px; font-size:12px; }
            .muted { color:#9ca3af; }
            .flash { padding: 12px 15px; border-radius: 8px; margin: 12px 0; }
            .flash-success { background:#e7f7e8; color:#1b5e20; border:1px solid #b7e0bb; }
            .flash-error { background:#ffecec; color:#7f0000; border:1px solid #ffb3b3; }
            .hidden { display: none; }
            .hint { font-size: 12px; color: #6b7280; margin-top: 4px; }
        </style>
        <script>
            function toggleForm(formId) {
                var form = document.getElementById(formId);
                if (form.classList.contains('hidden')) {
                    form.classList.remove('hidden');
                } else {
                    form.classList.add('hidden');
                }
            }
        </script>
    </head>
    <body>
        <?php foreach ($flash as $f): ?>
        <div class="flash flash-<?php echo $f['type'] === 'success' ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($f['msg']); ?>
        </div>
        <?php endforeach; ?>

        <?php if (!empty($sqlErrors)) { foreach ($sqlErrors as $e) { ?>
        <div style="background:#ffecec;color:#7f0000;border:1px solid #ffb3b3;padding:10px;margin:10px 0;">
            <strong>SQL Error (<?php echo htmlspecialchars((string)$e['context']); ?>):</strong><br>
            <div style="margin:6px 0;"><?php echo htmlspecialchars((string)$e['error']); ?></div>
            <?php if (!empty($e['sql'])) { ?>
            <div><strong>Query:</strong><br><code style="white-space:pre-wrap;"><?php echo htmlspecialchars((string)$e['sql']); ?></code></div>
            <?php } ?>
        </div>
        <?php } } ?>

        <script>
            (function(){
                try {
                    var dbg = <?php echo json_encode($debugInfo, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
                    console.log('[Admin Debug]', dbg);
                } catch (e) {
                    console.warn('Failed to output debug info', e);
                }
            })();
        </script>

        <h1>Gestione contenuti</h1>
        <form method="get" style="margin-bottom: 15px;">
            <label for="table">Seleziona tabella:</label>
            <select id="table" name="table" onchange="this.form.submit()">
                <?php
                    foreach ($candidateTables as $tbl) {
                        $sel = ($tbl === $selectedTable) ? 'selected' : '';
                        echo "<option value='" . htmlspecialchars($tbl) . "' $sel>" . htmlspecialchars($tbl) . "</option>";
                    }
                ?>
            </select>
            <noscript><input type="submit" value="Vai"></noscript>
        </form>

        <h2>Tabella: <?php echo htmlspecialchars((string)$selectedTable); ?></h2>
        <table border="0">
            <tr>
                <th>Immagine</th>
                <th>Titolo</th>
                <th>Descrizione</th>
                <th>Prezzo</th>
                <th>Stagione</th>
                <th>Azioni</th>
            </tr>
            <?php
                if ($selectedTable) {
                    $sql = "SELECT * FROM `" . $selectedTable . "`";
                    if ($result = $conn->query($sql)) {
                        while ($row = $result->fetch_assoc()) {
                            $idValue = $primaryKey && isset($row[$primaryKey]) ? $row[$primaryKey] : '';
                            $imgPath = htmlspecialchars((string)($row['path'] ?? ''));
                            $prezzoCell = '&mdash;';
                            if (isset($row['prezzo']) && $row['prezzo'] !== null && $row['prezzo'] !== '') {
                                $prezzoCell = formatEuro($row['prezzo']);
                                if (!empty($row['sconto']) && (int)$row['sconto'] > 0) {
                                    $prezzoCell .= ' <span class="mini-badge">-' . (int)$row['sconto'] . '%</span>';
                                }
                            }
                            $stagioneCell = '&mdash;';
                            if (!empty($row['stagionale'])) {
                                $stagioneCell = '<span class="mini-chip">' . htmlspecialchars((string)($row['stagione'] ?: 'Stagionale')) . '</span>';
                            }
                            echo "<tr>";
                            echo "<td>" . ($imgPath ? '<img class="thumb" src="' . $imgPath . '" alt="">' : '<span class="muted">n/d</span>') . "</td>";
                            echo "<td>" . htmlspecialchars((string)($row['titolo'] ?? '')) . "</td>";
                            echo "<td>" . htmlspecialchars((string)($row['descrizione'] ?? '')) . "</td>";
                            echo "<td>" . $prezzoCell . "</td>";
                            echo "<td>" . $stagioneCell . "</td>";
                            echo "<td>
                                    <a class='btn-edit' href='admin.php?table=" . urlencode($selectedTable) . "&edit=" . urlencode((string)$idValue) . "'>Modifica</a>
                                    <form method='post' style='display:inline; margin-left:6px;'>
                                        <input type='hidden' name='selected_table' value='" . htmlspecialchars($selectedTable) . "'>
                                        <input type='hidden' name='product_id' value='" . htmlspecialchars((string)$idValue) . "'>
                                        <input type='submit' name='delete_product' value='Elimina' class='delete-btn' onclick=\"return confirm('Eliminare questo prodotto?');\">
                                    </form>
                                  </td>";
                            echo "</tr>";
                        }
                        $result->free();
                    }
                }
            ?>
        </table>

        <div style="margin-bottom: 5px;">
            <?php if ($editMode): ?>
                <a class="btn-secondary" href="admin.php?table=<?php echo urlencode((string)$selectedTable); ?>">&larr; Annulla modifica</a>
            <?php else: ?>
                <button onclick="toggleForm('addProductForm')">Aggiungi prodotto</button>
            <?php endif; ?>
        </div>

        <!-- Add / Edit Product Form -->
        <div id="addProductForm" class="form-container <?php echo $editMode ? '' : 'hidden'; ?>">
            <h2><?php echo $editMode ? 'Modifica Prodotto' : 'Aggiungi Nuovo Prodotto'; ?></h2>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="selected_table" value="<?php echo htmlspecialchars((string)$selectedTable); ?>">
                <input type="hidden" name="update_product" value="<?php echo $editMode ? '1' : '0'; ?>">
                <input type="hidden" name="product_id" value="<?php echo $editMode ? htmlspecialchars((string)($editProduct[$primaryKey] ?? '')) : ''; ?>">
                <input type="hidden" name="existing_path" value="<?php echo $editMode ? htmlspecialchars((string)($editProduct['path'] ?? '')) : ''; ?>">

                <div class="form-group">
                    <label for="titolo">Titolo:</label>
                    <input type="text" id="titolo" name="titolo" value="<?php echo $editMode ? htmlspecialchars((string)($editProduct['titolo'] ?? '')) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label for="descrizione">Descrizione:</label>
                    <input type="text" id="descrizione" name="descrizione" value="<?php echo $editMode ? htmlspecialchars((string)($editProduct['descrizione'] ?? '')) : ''; ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="prezzo">Prezzo (&euro;):</label>
                        <input type="number" id="prezzo" name="prezzo" step="0.01" min="0" placeholder="es. 12,90" value="<?php echo $editMode && isset($editProduct['prezzo']) && $editProduct['prezzo'] !== null ? htmlspecialchars((string)$editProduct['prezzo']) : ''; ?>">
                        <div class="hint">Lascia vuoto se non vuoi mostrare un prezzo.</div>
                    </div>
                    <div class="form-group">
                        <label for="sconto">Sconto (%):</label>
                        <input type="number" id="sconto" name="sconto" step="1" min="0" max="100" placeholder="es. 20" value="<?php echo $editMode ? htmlspecialchars((string)($editProduct['sconto'] ?? '0')) : ''; ?>">
                        <div class="hint">Da 0 a 100. Lo sconto viene applicato sul prezzo.</div>
                    </div>
                </div>

                <div class="form-group checkbox-group">
                    <input type="checkbox" id="stagionale" name="stagionale" value="1" <?php echo ($editMode && !empty($editProduct['stagionale'])) ? 'checked' : ''; ?>>
                    <label for="stagionale" style="margin:0;">Prodotto stagionale (in evidenza)</label>
                </div>
                <div class="form-group">
                    <label for="stagione">Stagione:</label>
                    <input type="text" id="stagione" name="stagione" list="stagioni" placeholder="es. Natale, Inverno, Estate" value="<?php echo $editMode ? htmlspecialchars((string)($editProduct['stagione'] ?? '')) : ''; ?>">
                    <datalist id="stagioni">
                        <option value="Natale"></option>
                        <option value="Primavera"></option>
                        <option value="Estate"></option>
                        <option value="Autunno"></option>
                        <option value="Inverno"></option>
                    </datalist>
                    <div class="hint">Facoltativo: il nome della stagione da mostrare come etichetta.</div>
                </div>

                <div class="form-group">
                    <label for="product_image"><?php echo $editMode ? 'Cambia immagine (opzionale):' : 'Immagine Prodotto:'; ?></label>
                    <input type="file" id="product_image" name="product_image" accept="image/*" <?php echo $editMode ? '' : 'required'; ?>>
                    <?php if ($editMode && !empty($editProduct['path'])): ?>
                        <div class="hint">Immagine attuale: <?php echo htmlspecialchars((string)$editProduct['path']); ?> &mdash; caricala una nuova solo per sostituirla.</div>
                    <?php endif; ?>
                </div>

                <input type="submit" name="add_product" value="<?php echo $editMode ? 'Aggiorna Prodotto' : 'Salva Prodotto'; ?>">
            </form>
        </div>

        <?php
        // ---- "Chiedicelo": customer product requests ----
        $rqTableExists = false;
        if ($res = mysqli_query($conn, "SHOW TABLES LIKE 'richieste'")) {
            $rqTableExists = (mysqli_num_rows($res) > 0);
            mysqli_free_result($res);
        }
        ?>
        <h2 style="margin-top: 30px;">Richieste clienti &mdash; "Chiedicelo"</h2>
        <?php if (!$rqTableExists): ?>
            <p class="muted">La tabella <code>richieste</code> non esiste ancora: verr&agrave; creata automaticamente alla prima richiesta inviata dal form.</p>
        <?php else:
            $rqRes = mysqli_query($conn, "SELECT * FROM richieste ORDER BY creato_at DESC LIMIT 200");
            $rqCount = $rqRes ? mysqli_num_rows($rqRes) : 0;
        ?>
            <?php if ($rqCount === 0): ?>
                <p class="muted">Nessuna richiesta ricevuta finora.</p>
            <?php else: ?>
                <table border="0">
                    <tr>
                        <th>Data</th>
                        <th>Prodotto cercato</th>
                        <th>Dettagli</th>
                        <th>Contatti</th>
                        <th>Azioni</th>
                    </tr>
                    <?php while ($rq = mysqli_fetch_assoc($rqRes)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars((string)($rq['creato_at'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars((string)($rq['prodotto'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars((string)($rq['note'] ?? '')) ?: '<span class="muted">&mdash;</span>'; ?></td>
                            <td><?php echo htmlspecialchars((string)($rq['contatti'] ?? '')) ?: '<span class="muted">&mdash;</span>'; ?></td>
                            <td>
                                <form method="post" style="display:inline;">
                                    <input type="hidden" name="richiesta_id" value="<?php echo htmlspecialchars((string)$rq['id']); ?>">
                                    <input type="submit" name="delete_richiesta" value="Elimina" class="delete-btn" onclick="return confirm('Eliminare questa richiesta?');">
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    <?php if ($rqRes) { mysqli_free_result($rqRes); } ?>
                </table>
                <p class="hint">Ultime 200 richieste, dalla pi&ugrave; recente.</p>
            <?php endif; ?>
        <?php endif; ?>
    </body>
</html>