<?php
    $conn = mysqli_connect("localhost", "root", "", "ferramentaragazzo");
    if (!$conn) {
        die("Connection failed: " . mysqli_connect_error());
    }
    
    // Collect SQL errors to show inside the page body
    $sqlErrors = [];
    // Runtime debug info to help trace flow
    $debugInfo = [
        'requestMethod' => isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '',
        'postKeys' => array_keys(!empty($_POST) ? $_POST : []),
        'getKeys' => array_keys(!empty($_GET) ? $_GET : []),
        'selectedTable' => null,
        'fileError' => isset($_FILES['product_image']['error']) ? $_FILES['product_image']['error'] : null,
        'targetDirWritable' => is_writable('img/'),
        'uploadSuccess' => false,
        'attemptedInsertSql' => null,
        'attemptedDeleteSql' => null,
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

    // Handle product deletion
    if(isset($_POST['delete_product']) && isset($_POST['product_id']) && $selectedTable) {
        $product_id = mysqli_real_escape_string($conn, $_POST['product_id']);
        $pk = getPrimaryKeyColumn($conn, $selectedTable);
        if ($pk) {
            $delete_sql = "DELETE FROM `" . $selectedTable . "` WHERE `" . $pk . "` = '" . $product_id . "'";
            $debugInfo['attemptedDeleteSql'] = $delete_sql;
            if(mysqli_query($conn, $delete_sql)) {
                echo "<script>alert('Riga eliminata con successo!');</script>";
            } else {
                addSqlError('delete', $delete_sql, mysqli_error($conn));
            }
        }
    }
    
    // Handle product addition
    if(isset($_POST['add_product']) && $selectedTable) {
        $titolo = mysqli_real_escape_string($conn, $_POST['titolo']);
        $descrizione = mysqli_real_escape_string($conn, $_POST['descrizione']);
        
        // Handle file upload
        $target_dir = "img/";
        $upload_success = false;
        $path = "";
        
        if(isset($_FILES["product_image"]) && $_FILES["product_image"]["error"] == 0) {
            $file_name = basename($_FILES["product_image"]["name"]);
            $target_file = $target_dir . $file_name;
            $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
            
            // Check if image file is an actual image
            $check = getimagesize($_FILES["product_image"]["tmp_name"]);
            if($check !== false) {
                // Check file size (limit to 5MB)
                if ($_FILES["product_image"]["size"] <= 5000000) {
                    // Allow certain file formats
                    if($imageFileType == "jpg" || $imageFileType == "png" || $imageFileType == "jpeg" || $imageFileType == "gif" ) {
                        // Rename file to avoid duplicates
                        $new_file_name = uniqid() . "." . $imageFileType;
                        $target_file = $target_dir . $new_file_name;
                        
                        if (move_uploaded_file($_FILES["product_image"]["tmp_name"], $target_file)) {
                            $path = $target_file;
                            $upload_success = true;
                        } else {
//                            echo "<script>alert('Si è verificato un errore durante il caricamento del file.');</script>";
                        }
                    } else {
                        echo "<script>alert('Sono consentiti solo file JPG, JPEG, PNG e GIF.');</script>";
                    }
                } else {
                    echo "<script>alert('Il file è troppo grande. Dimensione massima: 5MB.');</script>";
                }
            } else {
                echo "<script>alert('Il file caricato non è un\'immagine.');</script>";
            }
        } else {
            echo "<script>alert('Seleziona un\'immagine da caricare.');</script>";
        }
        
        // Only insert into database if upload was successful
        if($upload_success) {
            $insert_sql = "INSERT INTO `" . $selectedTable . "` (titolo, descrizione, path) VALUES ('$titolo', '$descrizione', '$path')";
            $debugInfo['attemptedInsertSql'] = $insert_sql;
            
            if(mysqli_query($conn, $insert_sql)) {
                echo "<script>alert('Riga aggiunta con successo!');</script>";
            } else {
                addSqlError('insert', $insert_sql, mysqli_error($conn));
                // Delete the uploaded file if database insertion fails
                if(file_exists($path)) {
                    unlink($path);
                }
            }
        }
        $debugInfo['uploadSuccess'] = $upload_success;
    }
?>


<!DOCTYPE html>
<html>
    <head>
        <title>Admin Panel - Ferramenta Ragazzo</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            h1 { color: #333; }
            table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
            th, td { padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; }
            .form-container { margin-top: 20px; border: 1px solid #ddd; padding: 15px; background-color: #f9f9f9; }
            .form-group { margin-bottom: 15px; }
            label { display: block; margin-bottom: 5px; font-weight: bold; }
            input[type="text"] { width: 100%; padding: 8px; box-sizing: border-box; }
            button, input[type="submit"] { background-color: #4CAF50; color: white; padding: 10px 15px; border: none; cursor: pointer; margin-right: 10px; }
            button:hover, input[type="submit"]:hover { background-color: #45a049; }
            .delete-btn { background-color: #f44336; }
            .delete-btn:hover { background-color: #d32f2f; }
            .hidden { display: none; }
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
        <?php if (!empty($sqlErrors)) { foreach ($sqlErrors as $e) { ?>
        <div style="background:#ffecec;color:#7f0000;border:1px solid #ffb3b3;padding:10px;margin:10px 0;">
            <strong>SQL Error (<?php echo htmlspecialchars((string)$e['context']); ?>):</strong><br>
            <div style="margin:6px 0;"><?php echo htmlspecialchars((string)$e['error']); ?></div>
            <?php if (!empty($e['sql'])) { ?>
            <div><strong>Query:</strong><br><code style="white-space:pre-wrap;"><?php echo htmlspecialchars((string)$e['sql']); ?></code></div>
            <?php } ?>
        </div>
        <?php } } ?>
        <?php if (!empty($sqlErrors)) { ?>
        <script>
            (function() {
                try {
                    var errs = <?php echo json_encode($sqlErrors, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
                    if (Array.isArray(errs)) {
                        errs.forEach(function(e) {
                            console.error('[SQL Error][' + (e.context || 'unknown') + ']', (e.error || ''), '\nQuery:', (e.sql || ''));
                        });
                        try {
                            var evt = new CustomEvent('sqlError', { detail: errs });
                            window.dispatchEvent(evt);
                        } catch (ex) {
                            // ignore
                        }
                    }
                } catch (err) {
                    console.error('Failed to render SQL errors:', err);
                }
            })();
        </script>
        <?php } ?>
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
        <table border="1">
            <tr>
                <th>ID</th>
                <th>Titolo</th>
                <th>Descrizione</th>
                <th>Path</th>
                <th>Azioni</th>
            </tr>
            <?php
                if ($selectedTable) {
                    $pk = getPrimaryKeyColumn($conn, $selectedTable);
                    $sql = "SELECT * FROM `" . $selectedTable . "`";
                    if ($result = $conn->query($sql)) {
                        while ($row = $result->fetch_assoc()) {
                            echo "<tr>";
                            $idValue = $pk && isset($row[$pk]) ? $row[$pk] : '';
                            echo "<td>" . htmlspecialchars((string)$idValue) . "</td>";
                            echo "<td>" . htmlspecialchars((string)($row['titolo'] ?? '')) . "</td>";
                            echo "<td>" . htmlspecialchars((string)($row['descrizione'] ?? '')) . "</td>";
                            echo "<td>" . htmlspecialchars((string)($row['path'] ?? '')) . "</td>";
                            echo "<td>
                                    <form method='post' style='display:inline;'>
                                        <input type='hidden' name='selected_table' value='" . htmlspecialchars($selectedTable) . "'>
                                        <input type='hidden' name='product_id' value='" . htmlspecialchars((string)$idValue) . "'>
                                        <input type='submit' name='delete_product' value='Elimina' class='delete-btn'>
                                    </form>
                                  </td>";
                            echo "</tr>";
                        }
                        $result->free();
                    }
                }
            ?>
        </table>

        <button onclick="toggleForm('addProductForm')">Aggiungi prodotto</button>
        
        <!-- Add Product Form -->
        <div id="addProductForm" class="form-container hidden">
            <h2>Aggiungi Nuovo Prodotto</h2>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="selected_table" value="<?php echo htmlspecialchars((string)$selectedTable); ?>">
                <div class="form-group">
                    <label for="titolo">Titolo:</label>
                    <input type="text" id="titolo" name="titolo" required>
                </div>
                <div class="form-group">
                    <label for="descrizione">Descrizione:</label>
                    <input type="text" id="descrizione" name="descrizione" required>
                </div>
                <div class="form-group">
                    <label for="product_image">Immagine Prodotto:</label>
                    <input type="file" id="product_image" name="product_image" accept="image/*" required>
                </div>
                <input type="submit" name="add_product" value="Salva Prodotto">
            </form>
        </div>
    </body>
</html>