<?php
// Shared database connection for Ferramenta Ragazzo
$conn = mysqli_connect("localhost", "root", "", "ferramentaragazzo");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8mb4");

// Format a numeric price as Italian euro: 1234.5 -> "€ 1.234,50"
function formatEuro($value) {
    return '€ ' . number_format((float)$value, 2, ',', '.');
}

// Category registry: slug => [table, title, image]
$categories = [
    'utensileria'  => ['table' => 'utensileria',  'title' => 'Utensileria',           'image' => 'img/accessori.png'],
    'giardinaggio' => ['table' => 'giardinaggio', 'title' => 'Giardinaggio',          'image' => 'img/giardinaggio.png'],
    'ferramenta'   => ['table' => 'ferramenta',   'title' => 'Ferramenta',            'image' => 'img/ferrRagazzo.svg'],
    'pitture'      => ['table' => 'pitture',      'title' => 'Pitture',               'image' => 'img/ferrRagazzo.svg'],
    'pulizia'      => ['table' => 'pulizia',      'title' => 'Prodotti per la pulizia', 'image' => 'img/ferrRagazzo.svg'],
    'matElettrico' => ['table' => 'matElettrico', 'title' => 'Materiale elettrico',    'image' => 'img/ferrRagazzo.svg'],
];
