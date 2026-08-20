<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json');

try {
    $db = getDB();
    $stmt = $db->query("SELECT id, nombre, descripcion, precio, duracion_minutos, categoria, link_pago, imagen, activo FROM servicios WHERE activo = 1 ORDER BY id ASC");
    echo json_encode($stmt->fetchAll());
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al cargar servicios']);
}
