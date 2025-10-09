<?php
    $conn = mysqli_connect("localhost", "root", "", "ferramentaragazzo");
    if (!$conn) {
        die("Connection failed: " . mysqli_connect_error());
    }
?>

<!DOCTYPE html>
<html>
    <head>
        <link rel="stylesheet" href="styles.css">

    </head>
    <body>
        <header>
            <a href="index.php">
                <img id="logo" src="img/logo.png" alt="Ferramenta Ragazzo logo">                
            </a>
            
            <div class="dropdown" id="menuP">
                <button type="button" class="dropdown-toggle">Prodotti</button>
                <div class="dropdown-menu">
                    <div class="dropdown-item" data-value="utensileria" data-href="utensileria.php">Utensileria</div>
                    <div class="dropdown-item" data-value="giardinaggio" data-href="giardinaggio.php">Giardinaggio</div>
                    <div class="dropdown-item" data-value="ferramenta" data-href="ferramenta.php">Ferramenta</div>
                    <div class="dropdown-item" data-value="pitture" data-href="pitture.php">Pitture</div>
                    <div class="dropdown-item" data-value="pulizia" data-href="pulizia.php">Prodotti per la pulizia</div>
                    <div class="dropdown-item" data-value="matElettrico" data-href="matElettrico.php">Materiale elettrico</div>
                </div>
            </div>

            <div class="header-buttons">
                <button onclick="window.location.href='info.html'">INFO</button>
            </div>
        </header>

        <div class="container">
            <h1 class="secTitle">MATERIALI ELETTRICI</h1>

            <table style="border-spacing: 50px;">
                <?php
                    $sql = "SELECT * FROM matElettrico";
                    $result = $conn->query($sql);

                    if ($result) {
                        $count = 0;
                        echo "<tr>";
                        while ($row = $result->fetch_assoc()) {
                            if ($count > 0 && $count % 5 === 0) {
                                echo "</tr><tr>";
                            }

                            echo "<td>";
                            echo "<div class='section-text'>" . htmlspecialchars($row['titolo']) . "</div>";
                            echo "<div class='section-image'>";
                            echo "<a href='matElettrico.html'><img src='" . htmlspecialchars($row['path']) . "' alt='matElettrico'></a>";
                            echo "</div>";
                            echo "</td>";

                            $count++;
                        }
                        echo "</tr>";
                    }
                ?>
            </table>
        </div>
        <script src="dropdown.js"></script>
    </body>
</html>