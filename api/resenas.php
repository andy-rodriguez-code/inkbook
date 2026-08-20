<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json');

try {
    $db = getDB();
    $stmt = $db->query("SELECT id, nombre_cliente, rating, comentario, fecha FROM reviews ORDER BY fecha DESC LIMIT 20");
    $reviews = $stmt->fetchAll();
    echo json_encode($reviews);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([]);
}
