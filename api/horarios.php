<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/funciones.php';

header('Content-Type: application/json');

try {
    $db = getDB();
    $horarios = obtenerHorariosOperacion($db);
    echo json_encode($horarios);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([]);
}
