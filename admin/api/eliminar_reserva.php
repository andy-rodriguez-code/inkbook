<?php
// Incluir archivos necesarios
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/funciones.php';

// Iniciar sesión
session_start();

// Verificar que sea una petición DELETE
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

// Obtener el ID de la reserva desde la URL
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de reserva inválido']);
    exit;
}

try {
    $db = getDB();
    
    // Verificar que la reserva existe
    $stmt = $db->prepare("SELECT id FROM reservas WHERE id = ?");
    $stmt->execute([$id]);
    $reserva = $stmt->fetch();
    
    if (!$reserva) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Reserva no encontrada']);
        exit;
    }
    
    // Eliminar la reserva
    $stmt = $db->prepare("DELETE FROM reservas WHERE id = ?");
    $stmt->execute([$id]);
    
    // Registrar en el log
    registrarLog("Reserva eliminada: $id", 'INFO');
    
    // Enviar respuesta exitosa
    echo json_encode(['success' => true, 'message' => 'Reserva eliminada exitosamente']);
    
} catch (PDOException $e) {
    registrarLog("Error al eliminar reserva $id: " . $e->getMessage(), 'ERROR');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al eliminar la reserva: ' . $e->getMessage()]);
}
?>
